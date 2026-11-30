<?php

namespace App\Services\MicrosoftGraph;

use App\Enums\OrigenLicencia;
use App\Enums\TipoIncidenciaGraph;
use App\Exceptions\MicrosoftGraph\GraphSolicitudException;
use App\Models\Licencia;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Lee `subscribedSkus` y actualiza `licencias`. Escribe con el query builder,
 * fila por fila: no dispara la regla de cupo del formulario ni bloquea la tabla.
 */
class SincronizarCatalogoLicencias
{
    /**
     * Estados de Microsoft que dejan la licencia activa en ICU.
     *
     * @var list<string>
     */
    private const ESTADOS_ACTIVOS = ['Enabled', 'Warning'];

    public function __construct(
        private readonly GraphClient $cliente,
        private readonly MapaNombresLicencia $mapa,
    ) {}

    /**
     * @return bool Verdadero si el catálogo se leyó entero.
     *
     * @throws GraphSolicitudException Si la lectura falló: no se escribió nada.
     */
    public function ejecutar(BitacoraSincronizacion $bitacora): bool
    {
        $skus = [];

        // Primero se termina la lectura; después se escribe.
        foreach ($this->cliente->paginas('subscribedSkus') as $pagina) {
            array_push($skus, ...$pagina);
        }

        $ahora = now();
        $vistos = [];

        foreach ($skus as $sku) {
            $skuId = strtolower((string) ($sku['skuId'] ?? ''));
            $partNumber = (string) ($sku['skuPartNumber'] ?? '');

            if ($skuId === '' || $partNumber === '') {
                continue;
            }

            $bitacora->sumar('licencias_leidas');
            $vistos[] = $skuId;

            try {
                $this->guardar($sku, $skuId, $partNumber, $ahora, $bitacora);
            } catch (Throwable $exception) {
                report($exception);

                $bitacora->error(
                    TipoIncidenciaGraph::SkuDesconocido,
                    $partNumber,
                    'No se pudo guardar la licencia. La corrida siguió con las demás.',
                    ['sku_id' => $skuId],
                );
            }
        }

        $this->desactivarAusentes($vistos, $ahora, $bitacora);

        return true;
    }

    /**
     * @param  array<string, mixed>  $sku
     */
    private function guardar(array $sku, string $skuId, string $partNumber, Carbon $ahora, BitacoraSincronizacion $bitacora): void
    {
        $prepaid = (array) ($sku['prepaidUnits'] ?? []);
        $estadoGraph = (string) ($sku['capabilityStatus'] ?? 'Enabled');
        $total = (int) ($prepaid['enabled'] ?? 0);
        $consumidas = (int) ($sku['consumedUnits'] ?? 0);

        $datos = [
            'graph_sku_id' => $skuId,
            'sku_part_number' => $partNumber,
            'consumidas' => $consumidas,
            'total_licencias' => $total,
            'suspendidas' => (int) ($prepaid['suspended'] ?? 0),
            'en_advertencia' => (int) ($prepaid['warning'] ?? 0),
            'bloqueadas' => (int) ($prepaid['lockedOut'] ?? 0),
            'estado_graph' => $estadoGraph,
            'aplica_a' => $sku['appliesTo'] ?? null,
            'planes_servicio' => json_encode($this->planes($sku)),
            'estado' => in_array($estadoGraph, self::ESTADOS_ACTIVOS, true),
            'origen' => OrigenLicencia::Graph->value,
            'last_seen_at' => $ahora,
            'updated_at' => $ahora,
        ];

        $existente = $this->buscar($skuId, $partNumber);

        if ($existente !== null) {
            DB::table('licencias')->where('id', $existente)->update($datos);
            $bitacora->sumar('licencias_actualizadas');
        } else {
            DB::table('licencias')->insert($datos + [
                'nombre_licencia' => $this->nombreLibre($this->mapa->nombre($partNumber), $partNumber),
                'categoria' => 'MICROSOFT',
                'descripcion' => null,
                'nombre_editado' => false,
                'created_at' => $ahora,
            ]);
            $bitacora->sumar('licencias_creadas');
        }

        $conAviso = false;

        if ($consumidas > $total) {
            $conAviso = true;
            $bitacora->aviso(
                TipoIncidenciaGraph::Cupo,
                $partNumber,
                "Microsoft reporta {$consumidas} licencias consumidas y {$total} disponibles. Se guardó igual.",
            );
        }

        if (! in_array($estadoGraph, ['Enabled'], true)) {
            $conAviso = true;
        }

        if ($conAviso) {
            $bitacora->sumar('licencias_con_aviso');
        }
    }

    /**
     * Orden para reemplazar la misma fila en lugar de duplicar: skuId, código
     * técnico y, por último, el nombre contra el mapa de nombres conocidos.
     */
    private function buscar(string $skuId, string $partNumber): ?int
    {
        $porSku = Licencia::query()->where('graph_sku_id', $skuId)->value('id');

        if ($porSku !== null) {
            return (int) $porSku;
        }

        $porCodigo = Licencia::query()
            ->whereNull('graph_sku_id')
            ->where('sku_part_number', $partNumber)
            ->value('id');

        if ($porCodigo !== null) {
            return (int) $porCodigo;
        }

        $nombres = array_map('mb_strtolower', $this->mapa->nombres($partNumber));

        if ($nombres === []) {
            return null;
        }

        $porNombre = Licencia::query()
            ->whereNull('graph_sku_id')
            ->whereIn(DB::raw('lower(nombre_licencia)'), $nombres)
            ->orderBy('id')
            ->value('id');

        return $porNombre !== null ? (int) $porNombre : null;
    }

    /**
     * Si el nombre ya lo usa otra licencia, se le agrega el código técnico.
     */
    private function nombreLibre(string $nombre, string $partNumber): string
    {
        $ocupado = Licencia::query()->whereRaw('lower(nombre_licencia) = ?', [mb_strtolower($nombre)])->exists();

        return $ocupado && $nombre !== $partNumber ? "{$nombre} ({$partNumber})" : $nombre;
    }

    /**
     * @param  array<string, mixed>  $sku
     * @return list<array{id: ?string, nombre: ?string, estado: ?string}>
     */
    private function planes(array $sku): array
    {
        return array_values(array_map(fn (array $plan): array => [
            'id' => $plan['servicePlanId'] ?? null,
            'nombre' => $plan['servicePlanName'] ?? null,
            'estado' => $plan['provisioningStatus'] ?? null,
        ], array_filter((array) ($sku['servicePlans'] ?? []), 'is_array')));
    }

    /**
     * Las licencias de Microsoft que ya no vienen en una lectura completa pasan
     * a inactivas. No se borran.
     *
     * @param  list<string>  $vistos
     */
    private function desactivarAusentes(array $vistos, Carbon $ahora, BitacoraSincronizacion $bitacora): void
    {
        $desactivadas = Licencia::query()
            ->where('origen', OrigenLicencia::Graph)
            ->whereNotNull('graph_sku_id')
            ->when($vistos !== [], fn ($query) => $query->whereNotIn('graph_sku_id', $vistos))
            ->where('estado', true)
            ->update(['estado' => false, 'updated_at' => $ahora]);

        if ($desactivadas > 0) {
            $bitacora->sumar('licencias_desactivadas', $desactivadas);
        }
    }
}

<?php

namespace App\Services\MicrosoftGraph;

use App\Enums\OrigenLicencia;
use App\Enums\TipoIncidenciaGraph;
use App\Exceptions\MicrosoftGraph\GraphSolicitudException;
use App\Models\Licencia;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Lee los usuarios del dominio con sus `assignedLicenses` y actualiza
 * `licencias_usuarios`. Nunca crea usuarios ni toca su nombre, correo, área,
 * cargo, roles o acceso al panel. Respeta las asignaciones de origen manual.
 */
class SincronizarAsignacionesLicencias
{
    public const CAMPOS = 'id,displayName,mail,userPrincipalName,userType,accountEnabled,assignedLicenses';

    /**
     * @var array<string, array{id: int, nombre: string, codigo: ?string}>
     */
    private array $licencias = [];

    public function __construct(
        private readonly GraphClient $cliente,
        private readonly EmparejarUsuarioGraph $emparejador,
    ) {}

    /**
     * Licencias de Microsoft conocidas, indexadas por skuId.
     */
    public function hayCatalogo(): bool
    {
        return Licencia::query()->whereNotNull('graph_sku_id')->exists();
    }

    /**
     * @return bool Verdadero si se leyeron todas las páginas.
     */
    public function ejecutar(BitacoraSincronizacion $bitacora, string $dominio, ?int $limiteTiempo = null): bool
    {
        $this->cargarLicencias();

        $paginas = $this->cliente->paginas('users', [
            '$select' => self::CAMPOS,
            '$filter' => "endswith(userPrincipalName,'@{$dominio}') and userType eq 'Member'",
            '$count' => 'true',
            '$top' => 999,
        ], ['ConsistencyLevel' => 'eventual']);

        $numero = 0;

        try {
            foreach ($paginas as $cuentas) {
                $numero++;

                foreach ($cuentas as $cuenta) {
                    if (! $this->esCuentaDelDominio($cuenta, $dominio)) {
                        continue;
                    }

                    $this->procesarCuenta($cuenta, $bitacora);
                }

                if ($limiteTiempo !== null && time() >= $limiteTiempo) {
                    $bitacora->error(
                        TipoIncidenciaGraph::Http,
                        "Página {$numero}",
                        'Se alcanzó el tiempo máximo de la corrida. Lo ya leído quedó guardado; el resto se leerá en la próxima.',
                        continuo: false,
                    );

                    return false;
                }
            }
        } catch (GraphSolicitudException $exception) {
            $bitacora->error(
                $exception->codigo === 'throttling' ? TipoIncidenciaGraph::Throttling : TipoIncidenciaGraph::Http,
                'Página '.($numero + 1),
                $exception->getMessage().' Los usuarios de esa página y de las siguientes no se tocaron.',
                array_filter(['request_id' => $exception->requestId, 'estado_http' => $exception->estadoHttp]),
                continuo: false,
            );

            return false;
        }

        return true;
    }

    /**
     * El filtro de Graph se repite en ICU: dominio, miembro y nunca invitados.
     *
     * @param  array<string, mixed>  $cuenta
     */
    public function esCuentaDelDominio(array $cuenta, string $dominio): bool
    {
        $upn = strtolower((string) ($cuenta['userPrincipalName'] ?? ''));

        if ($upn === '' || str_contains($upn, '#ext#')) {
            return false;
        }

        if (($cuenta['userType'] ?? 'Member') !== 'Member') {
            return false;
        }

        return str_ends_with($upn, '@'.$dominio);
    }

    /**
     * @param  array<string, mixed>  $cuenta
     */
    private function procesarCuenta(array $cuenta, BitacoraSincronizacion $bitacora): void
    {
        $bitacora->sumar('usuarios_leidos');

        $correo = $this->emparejador->correo($cuenta) ?? (string) ($cuenta['userPrincipalName'] ?? '');
        $asignadas = array_values(array_filter((array) ($cuenta['assignedLicenses'] ?? []), 'is_array'));

        try {
            ['usuario' => $usuario, 'conflicto' => $conflicto] = $this->emparejador->emparejar($cuenta);

            if ($conflicto) {
                $bitacora->sumar('usuarios_omitidos');
                $bitacora->error(
                    TipoIncidenciaGraph::ConflictoGraphId,
                    $correo,
                    'La ficha de ICU con este correo ya está vinculada a otra cuenta de Microsoft. No se reasignó; revisa cuál es la correcta.',
                );

                return;
            }

            if ($usuario === null) {
                $bitacora->sumar('usuarios_sin_ficha');
                $bitacora->aviso(
                    TipoIncidenciaGraph::UsuarioSinFicha,
                    $correo,
                    'No hay ficha en ICU con este correo. Da el alta y vuelve a sincronizar.',
                    [
                        'nombre' => $cuenta['displayName'] ?? null,
                        'correo' => $correo,
                        'licencias' => $this->nombresDeLicencias($asignadas),
                    ],
                );

                return;
            }

            DB::transaction(fn () => $this->escribirUsuario($usuario, $cuenta, $asignadas, $bitacora));

            $bitacora->sumar('usuarios_emparejados');
        } catch (Throwable $exception) {
            report($exception);

            $bitacora->sumar('usuarios_omitidos');
            $bitacora->error(
                TipoIncidenciaGraph::UsuarioOmitido,
                $correo,
                'No se pudieron guardar las licencias de este usuario. La corrida siguió con los demás.',
            );
        }
    }

    /**
     * @param  array<string, mixed>  $cuenta
     * @param  list<array<string, mixed>>  $asignadas
     */
    private function escribirUsuario(User $usuario, array $cuenta, array $asignadas, BitacoraSincronizacion $bitacora): void
    {
        $ahora = now();

        DB::table('users')->where('id', $usuario->getKey())->update([
            'graph_user_id' => $cuenta['id'] ?? null,
            'graph_upn' => $cuenta['userPrincipalName'] ?? null,
            'graph_cuenta_activa' => (bool) ($cuenta['accountEnabled'] ?? false),
            'graph_sincronizado_at' => $ahora,
        ]);

        $vistas = [];

        foreach ($asignadas as $asignada) {
            $skuId = strtolower((string) ($asignada['skuId'] ?? ''));
            $licencia = $this->licencias[$skuId] ?? null;

            if ($licencia === null) {
                $bitacora->sumar('asignaciones_omitidas');
                $bitacora->error(
                    TipoIncidenciaGraph::AsignacionOmitida,
                    (string) $usuario->email,
                    "La licencia {$skuId} no está en el catálogo de ICU. Sincroniza el catálogo y vuelve a intentar.",
                    ['sku_id' => $skuId],
                );

                continue;
            }

            $vistas[] = $licencia['id'];
            $this->escribirAsignacion($usuario, $licencia['id'], $asignada, $ahora, $bitacora);
        }

        // Solo con el usuario leído por completo se apagan sus filas de Graph que ya no vinieron.
        $desactivadas = DB::table('licencias_usuarios')
            ->where('usuario_id', $usuario->getKey())
            ->where('origen', OrigenLicencia::Graph->value)
            ->where('estado', true)
            ->whereNull('deleted_at')
            ->whereIn('licencia_id', array_column($this->licencias, 'id'))
            ->when($vistas !== [], fn ($query) => $query->whereNotIn('licencia_id', $vistas))
            ->update(['estado' => false, 'updated_at' => $ahora]);

        if ($desactivadas > 0) {
            $bitacora->sumar('asignaciones_desactivadas', $desactivadas);
        }
    }

    /**
     * @param  array<string, mixed>  $asignada
     */
    private function escribirAsignacion(User $usuario, int $licenciaId, array $asignada, Carbon $ahora, BitacoraSincronizacion $bitacora): void
    {
        $planes = array_values(array_filter((array) ($asignada['disabledPlans'] ?? []), 'is_string'));
        $planesJson = $planes === [] ? null : json_encode($planes);

        $fila = DB::table('licencias_usuarios')
            ->where('usuario_id', $usuario->getKey())
            ->where('licencia_id', $licenciaId)
            ->first();

        if ($fila === null) {
            // El índice único resuelve un alta manual simultánea: si gana el panel,
            // la fila queda manual y aquí no se duplica.
            $insertadas = DB::table('licencias_usuarios')->insertOrIgnore([
                'usuario_id' => $usuario->getKey(),
                'licencia_id' => $licenciaId,
                'fecha' => $ahora->toDateString(),
                'estado' => true,
                'origen' => OrigenLicencia::Graph->value,
                'planes_deshabilitados' => $planesJson,
                'last_seen_at' => $ahora,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);

            if ($insertadas > 0) {
                $bitacora->sumar('asignaciones_creadas');

                return;
            }

            $fila = DB::table('licencias_usuarios')
                ->where('usuario_id', $usuario->getKey())
                ->where('licencia_id', $licenciaId)
                ->first();
        }

        if ($fila->origen !== OrigenLicencia::Graph->value) {
            // Manual: no se cambia estado ni origen, solo se anota que Graph también la trae.
            DB::table('licencias_usuarios')->where('id', $fila->id)->update(['last_seen_at' => $ahora]);
            $bitacora->sumar('asignaciones_sin_cambio');

            return;
        }

        $reactivar = ! $fila->estado || $fila->deleted_at !== null;

        DB::table('licencias_usuarios')->where('id', $fila->id)->update([
            'estado' => true,
            'deleted_at' => null,
            'planes_deshabilitados' => $planesJson,
            'last_seen_at' => $ahora,
            'updated_at' => $reactivar ? $ahora : $fila->updated_at,
        ]);

        $bitacora->sumar($reactivar ? 'asignaciones_reactivadas' : 'asignaciones_sin_cambio');
    }

    private function cargarLicencias(): void
    {
        $this->licencias = [];

        Licencia::query()
            ->whereNotNull('graph_sku_id')
            ->get(['id', 'graph_sku_id', 'nombre_licencia', 'sku_part_number'])
            ->each(function (Licencia $licencia): void {
                $this->licencias[strtolower((string) $licencia->graph_sku_id)] = [
                    'id' => (int) $licencia->id,
                    'nombre' => (string) $licencia->nombre_licencia,
                    'codigo' => $licencia->sku_part_number,
                ];
            });
    }

    /**
     * @param  list<array<string, mixed>>  $asignadas
     * @return list<string>
     */
    private function nombresDeLicencias(array $asignadas): array
    {
        return array_values(array_map(function (array $asignada): string {
            $skuId = strtolower((string) ($asignada['skuId'] ?? ''));

            return $this->licencias[$skuId]['nombre'] ?? $skuId;
        }, $asignadas));
    }
}

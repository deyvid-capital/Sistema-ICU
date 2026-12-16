<?php

namespace Database\Seeders;

use App\Models\AccesoDaza;
use App\Models\AccesoInternet;
use App\Models\AccesoSharepoint;
use App\Models\AccesoSistema;
use App\Models\AccesoVirtual;
use App\Models\AccUdCompartida;
use App\Models\AzureAd;
use App\Models\NivelAcceso;
use App\Models\User;
use Database\Seeders\Concerns\MigraDatosReales;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Paso 3 de la migración de datos reales (database/data-originales): catálogos
 * y accesos de cada persona (sistemas, SharePoint, Wi-Fi, virtuales y VPN,
 * unidades compartidas, Azure AD y DAZA).
 *
 * - Conserva los ids de los catálogos (sistemas, sitios, máquinas virtuales,
 *   VPN y fondos), porque los CSV de accesos los usan.
 * - Los niveles se buscan por nombre; el id del CSV se traduce al de la base.
 * - accesos_sistemas.csv trae una fila por nivel: las filas de la misma persona
 *   y el mismo sistema se juntan en un acceso con todos sus niveles.
 * - Requiere el paso 1 (usuarios) y el admin creado por DatabaseSeeder.
 *
 * Es idempotente: se puede volver a correr sin duplicar.
 */
class MigracionAccesosSeeder extends Seeder
{
    use MigraDatosReales;
    use WithoutModelEvents;

    /** @var Collection<string, string> email => id */
    private Collection $usuarios;

    public function run(): void
    {
        $this->usuarios = User::query()->pluck('id', 'email')
            ->mapWithKeys(fn (string $id, ?string $email): array => [mb_strtolower((string) $email) => $id]);

        DB::transaction(function (): void {
            $totales = [
                'Sistemas' => $this->migrarAccesosSistemas(),
                'SharePoint' => $this->migrarSharepoint(),
                'Wi-Fi' => $this->migrarWifi(),
                'Virtuales/VPN' => $this->migrarVirtuales(),
                'Unidades compartidas' => $this->migrarUnidades(),
                'Azure AD' => $this->migrarAzure(),
                'DAZA' => $this->migrarDaza(),
            ];

            $this->command?->info(collect($totales)->map(fn (int $total, string $nombre): string => "{$nombre}: {$total}")->implode(' · '));
        });

        $this->reportarAvisos();
    }

    private function migrarAccesosSistemas(): int
    {
        $this->catalogoConIds('sistemas', 'id_sistema', array_values(array_filter(array_map(
            fn (array $fila): ?array => filled($fila['id_sistema']) ? ['id_sistema' => (int) $fila['id_sistema'], 'nombre_sistema' => $fila['nombre_sistema']] : null,
            $this->rowsFromCsv('sistemas.csv'),
        ))), ['nombre_sistema']);

        $niveles = [];

        foreach ($this->rowsFromCsv('niveles_acceso.csv') as $fila) {
            if (filled($fila['id'])) {
                $niveles[(int) $fila['id']] = NivelAcceso::query()->firstOrCreate(['nombre' => $fila['nombre']])->getKey();
            }
        }

        /** @var array<int, int> $accesoPorFila id del CSV => id del acceso en la base */
        $accesoPorFila = [];

        foreach ($this->rowsFromCsv('accesos_sistemas.csv') as $n => $fila) {
            $usuarioId = $this->usuarioDe($this->usuarios, $fila['email'], 'accesos_sistemas.csv L'.($n + 2));

            if ($usuarioId === null) {
                continue;
            }

            $acceso = AccesoSistema::query()->firstOrNew(['usuario_id' => $usuarioId, 'id_sistema' => (int) $fila['id_sistema']]);

            // Varias filas del mismo acceso (una por nivel): activo si alguna lo está.
            $acceso->fill([
                'usuario_sistema' => $acceso->usuario_sistema ?? $this->nullableCsvValue($fila['usuario_sistema']),
                'fecha_inicio' => $acceso->fecha_inicio ?? $this->nullableCsvValue($fila['fecha_inicio']),
                'estado' => ($acceso->exists && $acceso->estado) || $this->booleano($fila['estado']),
            ])->save();

            $accesoPorFila[(int) $fila['id']] = $acceso->getKey();
        }

        $nivelesPorAcceso = [];

        foreach ($this->rowsFromCsv('acceso_sistema_nivel.csv') as $n => $fila) {
            $accesoId = $accesoPorFila[(int) $fila['acceso_sistema_id']] ?? null;
            $nivelId = $niveles[(int) $fila['nivel_accesos_id']] ?? null;

            if ($accesoId === null || $nivelId === null) {
                $this->avisos[] = 'acceso_sistema_nivel.csv L'.($n + 2).' omitida: el acceso o el nivel no existe.';

                continue;
            }

            $nivelesPorAcceso[$accesoId][] = $nivelId;
        }

        foreach ($nivelesPorAcceso as $accesoId => $ids) {
            AccesoSistema::query()->find($accesoId)?->nivelesAcceso()->syncWithoutDetaching(array_unique($ids));
        }

        return count(array_unique($accesoPorFila));
    }

    private function migrarSharepoint(): int
    {
        $this->catalogoConIds('sitios_sharepoint', 'id', array_values(array_filter(array_map(
            fn (array $fila): ?array => filled($fila['id']) ? [
                'id' => (int) $fila['id'],
                'nombre_sitio' => $fila['nombre_sitio'],
                'url' => $fila['url'],
                'estado' => $this->booleano($fila['estado']),
            ] : null,
            $this->rowsFromCsv('sitios_sharepoint.csv'),
        ))), ['nombre_sitio', 'url', 'estado']);

        return $this->porUsuario('accesos_sharepoint.csv', 'email_usuario', fn (string $usuarioId, array $fila) => AccesoSharepoint::query()->updateOrCreate(
            ['usuario_id' => $usuarioId, 'sitio_id' => (int) $fila['sitio_id']],
            ['estado' => $this->booleano($fila['estado'])],
        ));
    }

    private function migrarWifi(): int
    {
        return $this->porUsuario('accesos_wifi.csv', 'email_usuario', fn (string $usuarioId, array $fila) => AccesoInternet::query()->updateOrCreate(
            ['usuario_id' => $usuarioId],
            [
                'usuario_red' => $fila['usuario_red'],
                'nivel_acceso' => $fila['nivel_acceso'],
                'estado' => $this->booleano($fila['estado']),
                'fecha' => $this->nullableCsvValue($fila['fecha']),
            ],
        ));
    }

    private function migrarVirtuales(): int
    {
        $this->catalogoConIds('virtuales', 'id', array_values(array_filter(array_map(
            fn (array $fila): ?array => filled($fila['id']) ? ['id' => (int) $fila['id'], 'maquina_virtual' => $fila['maquina_virtual'], 'estado' => $this->booleano($fila['estado'])] : null,
            $this->rowsFromCsv('virtuales.csv'),
        ))), ['maquina_virtual', 'estado']);

        $this->catalogoConIds('recursos_vpn', 'id', array_values(array_filter(array_map(
            fn (array $fila): ?array => filled($fila['id']) ? ['id' => (int) $fila['id'], 'nombre_vpn' => $fila['nombre_vpn'], 'estado' => $this->booleano($fila['estado'])] : null,
            $this->rowsFromCsv('vpns.csv'),
        ))), ['nombre_vpn', 'estado']);

        return $this->porUsuario('accesos_virtuales.csv', 'email_usuario', function (string $usuarioId, array $fila, string $linea): void {
            $virtualId = $this->nullableCsvValue($fila['virtual_id']);
            $vpnId = $this->nullableCsvValue($fila['vpn_id']);

            if ($virtualId === null && $vpnId === null) {
                $this->avisos[] = "{$linea} omitida: no tiene máquina virtual ni VPN.";

                return;
            }

            AccesoVirtual::query()->updateOrCreate(
                ['usuario_id' => $usuarioId, 'virtual_id' => $virtualId, 'vpn_id' => $vpnId],
                ['estado' => $this->booleano($fila['estado'])],
            );
        });
    }

    private function migrarUnidades(): int
    {
        return $this->porUsuario('accesos_unidades_compartidas.csv', 'email_usuario', fn (string $usuarioId, array $fila) => AccUdCompartida::query()->updateOrCreate(
            ['usuario_id' => $usuarioId, 'unidad_compartida' => $fila['unidad_compartida']],
            ['estado' => $this->booleano($fila['estado'])],
        ));
    }

    private function migrarAzure(): int
    {
        return $this->porUsuario('azure_ad.csv', 'email', fn (string $usuarioId, array $fila) => AzureAd::query()->updateOrCreate(
            ['usuario_id' => $usuarioId],
            [
                'iniciales' => $this->nullableCsvValue($fila['iniciales']),
                'sincronizacion' => $this->nullableCsvValue($fila['sincronizacion']),
                'mfa' => $this->booleano($fila['mfa']),
                'estado' => $this->booleano($fila['estado']),
            ],
        ));
    }

    private function migrarDaza(): int
    {
        $this->catalogoConIds('fondos', 'id_fondo', array_values(array_filter(array_map(
            fn (array $fila): ?array => filled($fila['id_fondo']) ? ['id_fondo' => (int) $fila['id_fondo'], 'codigo' => $fila['codigo'], 'nombre_completo' => $this->nullableCsvValue($fila['nombre_completo'])] : null,
            $this->rowsFromCsv('fondos.csv'),
        ))), ['codigo', 'nombre_completo']);

        return $this->porUsuario('acceso_daza.csv', 'email_usuario', fn (string $usuarioId, array $fila) => AccesoDaza::query()->updateOrCreate(
            ['usuario_id' => $usuarioId, 'fondo_id' => (int) $fila['fondo_id'], 'ambiente' => $fila['ambiente']],
            [
                'usuario_daza' => $this->nullableCsvValue($fila['usuario_daza']),
                'nivel_acceso' => $this->nullableCsvValue($fila['nivel_acceso']),
                'estado' => $this->booleano($fila['estado']),
                'fecha' => $this->nullableCsvValue($fila['fecha']),
            ],
        ));
    }

    /**
     * Recorre un CSV de accesos y llama a `$guardar` con el usuario de cada fila.
     *
     * @param  callable(string, array<string, string>, string): mixed  $guardar
     */
    private function porUsuario(string $archivo, string $columnaEmail, callable $guardar): int
    {
        $total = 0;

        foreach ($this->rowsFromCsv($archivo) as $n => $fila) {
            if (blank($fila[$columnaEmail] ?? null)) {
                continue;
            }

            $linea = "{$archivo} L".($n + 2);
            $usuarioId = $this->usuarioDe($this->usuarios, $fila[$columnaEmail], $linea);

            if ($usuarioId === null) {
                continue;
            }

            $guardar($usuarioId, $fila, $linea);
            $total++;
        }

        return $total;
    }
}

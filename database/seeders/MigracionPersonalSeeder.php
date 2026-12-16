<?php

namespace Database\Seeders;

use App\Models\Movimiento;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\ReadsCsvData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Paso 1 de la migración de datos reales (database/data-originales): áreas,
 * cargos, usuarios y sus movimientos.
 *
 * - Conserva los ids de áreas y cargos del CSV, porque Usuarios y Movimiento los usan.
 * - «Comite de Auditoria» (12) se une a «Comité de Auditoría Interna» (11).
 * - El nombre completo se arma con nombres + apellidos.
 * - Los movimientos (fecha yyyy-mm-dd) se insertan en orden de fecha y, el mismo día,
 *   la Baja antes que el Alta (así se registra un cambio de cargo). Los que no cumplen
 *   las reglas del formulario se omiten y se reportan.
 * - Sin eventos de modelo: una Baja no da de baja accesos, no avisa a los admins
 *   y la migración no llena el registro de actividad.
 *
 * Es idempotente: se puede volver a correr sin duplicar.
 */
class MigracionPersonalSeeder extends Seeder
{
    use ReadsCsvData;
    use WithoutModelEvents;

    /**
     * Áreas que se unen a otra: [id que desaparece => id que queda].
     *
     * @var array<int, int>
     */
    public const AREAS_UNIFICADAS = [12 => 11];

    /** @var list<string> */
    private array $avisos = [];

    protected function carpetaCsv(): string
    {
        return 'data-originales';
    }

    public function run(): void
    {
        DB::transaction(function (): void {
            $areas = $this->migrarAreas();
            $cargos = $this->migrarCargos();
            $usuarios = $this->migrarUsuarios();
            $movimientos = $this->migrarMovimientos();

            $this->command?->info("Áreas: {$areas} · Cargos: {$cargos} · Usuarios: {$usuarios} · Movimientos: {$movimientos}");
        });

        foreach ($this->avisos as $aviso) {
            $this->command?->warn($aviso);
        }
    }

    private function migrarAreas(): int
    {
        $filas = collect($this->rowsFromCsv('Areas.csv'))
            ->filter(fn (array $fila): bool => filled($fila['id_area']) && ! isset(self::AREAS_UNIFICADAS[(int) $fila['id_area']]))
            ->map(fn (array $fila): array => [
                'id_area' => (int) $fila['id_area'],
                'area' => $fila['area'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        DB::table('areas')->upsert($filas->values()->all(), ['id_area'], ['area', 'updated_at']);
        $this->ajustarSecuencia('areas', 'id_area');

        return $filas->count();
    }

    private function migrarCargos(): int
    {
        $filas = collect($this->rowsFromCsv('Cargos.csv'))
            ->filter(fn (array $fila): bool => filled($fila['id_cargo']))
            ->map(fn (array $fila): array => [
                'id_cargo' => (int) $fila['id_cargo'],
                'area_id' => $this->area($fila['area_id']),
                'cargo' => $fila['cargo'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        DB::table('cargos')->upsert($filas->values()->all(), ['id_cargo'], ['area_id', 'cargo', 'updated_at']);
        $this->ajustarSecuencia('cargos', 'id_cargo');

        return $filas->count();
    }

    private function migrarUsuarios(): int
    {
        $total = 0;

        foreach ($this->rowsFromCsv('Usuarios.csv') as $fila) {
            $email = mb_strtolower($fila['email'] ?? '');

            if ($email === '') {
                continue;
            }

            $nombres = $this->sinEspaciosDobles($fila['nombres']);
            $apellidos = $this->sinEspaciosDobles($fila['apellidos']);

            User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'nombres' => $nombres,
                    'apellidos' => $apellidos,
                    'name' => trim("{$nombres} {$apellidos}"),
                    'carnet' => $this->nullableCsvValue($fila['carnet']),
                    'telefono' => $this->nullableCsvValue($this->sinEspaciosDobles($fila['telefono'])),
                    'id_area' => $this->area($fila['id_area']),
                    'id_cargo' => $this->nullableCsvValue($fila['id_cargo']) === null ? null : (int) $fila['id_cargo'],
                ],
            );

            $total++;
        }

        return $total;
    }

    private function migrarMovimientos(): int
    {
        $usuarios = User::query()->pluck('id', 'email');
        $total = 0;

        $porUsuario = collect($this->rowsFromCsv('Movimiento.csv'))
            ->filter(fn (array $fila): bool => filled($fila['email']))
            ->map(fn (array $fila, int $indice): array => [
                'linea' => $indice + 2,
                'email' => mb_strtolower($fila['email']),
                'tipo' => $fila['tipo'],
                'fecha' => CarbonImmutable::createFromFormat('!Y-m-d', $fila['fecha']),
                'cargo_id' => (int) $fila['cargo_id'],
            ])
            ->groupBy('email');

        foreach ($porUsuario as $email => $movimientos) {
            $usuarioId = $usuarios->get($email);

            if ($usuarioId === null) {
                $this->avisos[] = "Movimientos de {$email} omitidos: no existe en Usuarios.csv.";

                continue;
            }

            $abierta = null;

            foreach ($this->ordenados($movimientos) as $movimiento) {
                $error = $this->errorDeSecuencia($movimiento, $abierta);

                if ($error !== null) {
                    $this->avisos[] = "Movimiento.csv L{$movimiento['linea']} ({$email}) omitido: {$error}";

                    continue;
                }

                $this->guardar($usuarioId, $movimiento['tipo'], $movimiento['fecha'], $movimiento['cargo_id']);
                $abierta = $movimiento['tipo'] === 'Alta' ? $movimiento['cargo_id'] : null;
                $total++;
            }
        }

        return $total;
    }

    /**
     * Por fecha; el mismo día, la Baja antes que el Alta (cambio de cargo).
     *
     * @param  Collection<int, array{linea: int, email: string, tipo: string, fecha: CarbonImmutable, cargo_id: int}>  $movimientos
     * @return Collection<int, array{linea: int, email: string, tipo: string, fecha: CarbonImmutable, cargo_id: int}>
     */
    private function ordenados(Collection $movimientos): Collection
    {
        return $movimientos->sortBy([
            fn (array $a, array $b): int => $a['fecha'] <=> $b['fecha'],
            fn (array $a, array $b): int => ($a['tipo'] === 'Alta') <=> ($b['tipo'] === 'Alta'),
        ])->values();
    }

    /**
     * Las mismas reglas que el formulario de movimientos (B2, B3, B4 y B5).
     *
     * @param  array{tipo: string, cargo_id: int}  $movimiento
     */
    private function errorDeSecuencia(array $movimiento, ?int $abierta): ?string
    {
        return match (true) {
            ! in_array($movimiento['tipo'], ['Alta', 'Baja'], true) => "tipo «{$movimiento['tipo']}» desconocido.",
            $movimiento['tipo'] === 'Alta' && $abierta !== null => "ya tiene un Alta abierta en el cargo {$abierta}.",
            $movimiento['tipo'] === 'Baja' && $abierta === null => 'no hay un Alta abierta que cerrar.',
            $movimiento['tipo'] === 'Baja' && $abierta !== $movimiento['cargo_id'] => "la Baja (cargo {$movimiento['cargo_id']}) no cierra el Alta abierta (cargo {$abierta}).",
            default => null,
        };
    }

    private function guardar(string $usuarioId, string $tipo, CarbonImmutable $fecha, int $cargoId): void
    {
        Movimiento::query()->firstOrCreate([
            'usuario_id' => $usuarioId,
            'tipo' => $tipo,
            'fecha' => $fecha->toDateString(),
            'cargo_id' => $cargoId,
        ]);
    }

    private function area(?string $valor): ?int
    {
        $id = $this->nullableCsvValue($valor);

        if ($id === null) {
            return null;
        }

        return self::AREAS_UNIFICADAS[(int) $id] ?? (int) $id;
    }

    private function sinEspaciosDobles(?string $valor): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $this->cleanCsvValue($valor)));
    }

    /**
     * Tras insertar con ids explícitos, PostgreSQL debe seguir desde el mayor.
     */
    private function ajustarSecuencia(string $tabla, string $columna): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("SELECT setval(pg_get_serial_sequence('{$tabla}', '{$columna}'), COALESCE((SELECT MAX({$columna}) FROM {$tabla}), 1))");
    }
}

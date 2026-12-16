<?php

namespace Database\Seeders;

use App\Enums\EstadoCargador;
use App\Enums\EstadoEquipo;
use App\Enums\OrigenRecepcion;
use App\Models\AsignacionCargador;
use App\Models\AsignacionEquipo;
use App\Models\EntregaEquipo;
use App\Models\RecepcionEquipo;
use App\Models\User;
use Database\Seeders\Concerns\MigraDatosReales;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Paso 4 de la migración de datos reales (database/data-originales): catálogos
 * de hardware, equipos, cargadores con su equipo y la historia de cada equipo
 * con las personas (asignación, entrega y recepción).
 *
 * - Conserva los ids de los catálogos de hardware, porque Equipos.csv los usa.
 * - Las asignaciones van en orden cronológico; su id del CSV se traduce al de la
 *   base para enlazar la entrega y la recepción.
 * - Escribe directo, sin GestorAsignaciones: la historia ya viene completa (cada
 *   asignación cerrada trae su recepción) y el gestor generaría números nuevos.
 * - Requiere el paso 1 (usuarios). Lo que no cumple las reglas se omite y se reporta.
 *
 * Es idempotente: se puede volver a correr sin duplicar.
 */
class MigracionEquiposSeeder extends Seeder
{
    use MigraDatosReales;
    use WithoutModelEvents;

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->migrarCatalogos();
            $equipos = $this->migrarEquipos();
            $cargadores = $this->migrarCargadores();
            [$asignaciones, $entregas, $recepciones] = $this->migrarAsignaciones();

            $this->command?->info("Equipos: {$equipos} · Cargadores: {$cargadores} · Asignaciones: {$asignaciones} · Entregas: {$entregas} · Recepciones: {$recepciones}");
        });

        $this->revisarEstados();
        $this->reportarAvisos();
    }

    private function migrarCatalogos(): void
    {
        foreach ([
            ['Modelos_equipos.csv', 'modelos_laptops', 'id_modelo', 'nombre'],
            ['Microprocesadores_equipos.csv', 'microprocesadores', 'id_microprocesador', 'nombre_micro'],
            ['Ram_equipos.csv', 'memorias_ram', 'id_ram', 'tipo_ram'],
            ['Tarjeta_video_equipos.csv', 'tarjetas_video', 'id_gpu', 'nombre_gpu'],
        ] as [$archivo, $tabla, $id, $nombre]) {
            $this->catalogoConIds($tabla, 'id', array_values(array_filter(array_map(
                fn (array $fila): ?array => filled($fila[$id]) ? ['id' => (int) $fila[$id], $nombre => $fila[$nombre]] : null,
                $this->rowsFromCsv($archivo),
            ))), [$nombre]);
        }
    }

    private function migrarEquipos(): int
    {
        $filas = [];

        foreach ($this->rowsFromCsv('Equipos.csv') as $n => $fila) {
            $serviceTag = $this->nullableCsvValue($fila['service_tag']);

            if ($serviceTag === null) {
                continue;
            }

            $estado = EstadoEquipo::tryFrom(mb_strtolower($fila['estado']));

            if ($estado === null) {
                $this->avisos[] = 'Equipos.csv L'.($n + 2)." ({$serviceTag}): estado «{$fila['estado']}» desconocido; queda «sin asignar».";
            }

            $filas[] = [
                'service_tag' => $serviceTag,
                'modelo_id' => (int) $fila['modelo_id'],
                'microprocesador_id' => (int) $fila['microprocesador_id'],
                'disco_duro' => $this->nullableCsvValue($fila['disco_duro']),
                'ram_id' => (int) $fila['ram_id'],
                'gpu_id' => $this->nullableCsvValue($fila['gpu_id']) === null ? null : (int) $fila['gpu_id'],
                'proveedor' => $this->nullableCsvValue($fila['proveedor']),
                'inicio_garantia' => $this->nullableCsvValue($fila['inicio_garantia']),
                'venc_garantia' => $this->nullableCsvValue($fila['venc_garantia']),
                'nombre_equipo' => $this->nullableCsvValue($fila['nombre_equipo']) ?? 'BOCS',
                'bloqueo_bios' => $this->booleano($fila['bloqueo_bios']),
                'so' => $this->nullableCsvValue($fila['so']) ?? 'Windows 11 Pro',
                'licencia_so' => $this->nullableCsvValue($fila['licencia_so']),
                'etiquetado' => $this->booleano($fila['etiquetado']),
                'usuario_admin' => $this->booleano($fila['usuario_admin']),
                'litigation_hold' => $this->booleano($fila['litigation_hold']),
                'bitlocker' => $this->booleano($fila['bitlocker']),
                'estado' => ($estado ?? EstadoEquipo::SinAsignar)->value,
                'observaciones' => $this->nullableCsvValue($fila['observaciones']),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('equipos')->upsert($filas, ['service_tag'], array_keys(array_diff_key($filas[0] ?? [], ['service_tag' => 0, 'created_at' => 0])));

        return count($filas);
    }

    private function migrarCargadores(): int
    {
        $total = 0;

        foreach ($this->rowsFromCsv('cargadores.csv') as $fila) {
            $serial = $this->nullableCsvValue($fila['serial_cargador']);

            if ($serial === null) {
                continue;
            }

            DB::table('cargadores')->upsert([[
                'serial' => $serial,
                'marca' => $this->nullableCsvValue($fila['Marca']),
                'modelo' => $this->nullableCsvValue($fila['modelo_cargador']),
                'estado' => (EstadoCargador::tryFrom(mb_strtolower($fila['estado'])) ?? EstadoCargador::Disponible)->value,
                'observaciones' => $this->nullableCsvValue($fila['observaciones']),
                'created_at' => now(),
                'updated_at' => now(),
            ]], ['serial'], ['marca', 'modelo', 'estado', 'observaciones', 'updated_at']);

            $total++;
        }

        foreach ($this->rowsFromCsv('asignacion_cargadores.csv') as $n => $fila) {
            if (blank($fila['serial_cargador'])) {
                continue;
            }

            AsignacionCargador::query()->firstOrCreate(
                ['serial_cargador' => $fila['serial_cargador'], 'service_tag' => $fila['service_tag'], 'fecha_inicio' => $fila['fecha_inicio']],
                ['observaciones' => $this->nullableCsvValue($fila['observaciones'])],
            );
        }

        return $total;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function migrarAsignaciones(): array
    {
        $usuarios = User::query()->pluck('id', 'email')
            ->mapWithKeys(fn (string $id, ?string $email): array => [mb_strtolower((string) $email) => $id]);

        /** @var array<int, int> $ids id del CSV => id en la base */
        $ids = [];

        foreach ($this->rowsFromCsv('asiganciones_equipos.csv') as $n => $fila) {
            $usuarioId = $this->usuarioDe($usuarios, $fila['correo'], 'asiganciones_equipos.csv L'.($n + 2));

            if ($usuarioId === null) {
                continue;
            }

            $asignacion = AsignacionEquipo::query()->updateOrCreate(
                ['service_tag' => $fila['service_tag'], 'usuario_id' => $usuarioId, 'fecha_inicio' => $fila['fecha_inicio']],
                ['fecha_fin' => $this->nullableCsvValue($fila['fecha_fin'])],
            );

            $ids[(int) $fila['asignacion_id']] = $asignacion->getKey();
        }

        $entregas = 0;

        foreach ($this->rowsFromCsv('entregas_equipos.csv') as $n => $fila) {
            $asignacionId = $ids[(int) $fila['asignacion_id']] ?? null;

            if ($asignacionId === null) {
                $this->avisos[] = 'entregas_equipos.csv L'.($n + 2)." omitida: la asignación {$fila['asignacion_id']} no se migró.";

                continue;
            }

            EntregaEquipo::query()->updateOrCreate(['asignacion_id' => $asignacionId], [
                'numero' => $fila['numero'],
                'fecha' => $fila['fecha'],
                'accesorios' => json_decode($fila['accesorios'] ?: '[]', true) ?? [],
                'observaciones' => $this->nullableCsvValue($fila['OBSERVACIONES']),
                'nota' => $this->nullableCsvValue($fila['NOTA']),
            ]);
            $entregas++;
        }

        $recepciones = 0;

        foreach ($this->rowsFromCsv('recepcion_equipos.csv') as $n => $fila) {
            $asignacionId = $ids[(int) $fila['asignacion_id']] ?? null;

            if ($asignacionId === null) {
                $this->avisos[] = 'recepcion_equipos.csv L'.($n + 2)." omitida: la asignación {$fila['asignacion_id']} no se migró.";

                continue;
            }

            RecepcionEquipo::query()->updateOrCreate(['asignacion_id' => $asignacionId], [
                'numero' => $fila['numero'],
                'fecha' => $fila['fecha'],
                'accesorios' => [],
                'origen' => OrigenRecepcion::Manual,
                'observaciones' => $this->nullableCsvValue($fila['observaciones']),
            ]);
            $recepciones++;
        }

        return [count($ids), $entregas, $recepciones];
    }

    /**
     * «Asignado» debe corresponder a una asignación activa, y al revés.
     */
    private function revisarEstados(): void
    {
        $conAsignacion = AsignacionEquipo::query()->whereNull('fecha_fin')->pluck('service_tag')->flip();

        DB::table('equipos')->orderBy('service_tag')->get(['service_tag', 'estado'])->each(function (object $equipo) use ($conAsignacion): void {
            $asignado = $equipo->estado === EstadoEquipo::Asignado->value;

            if ($asignado && ! $conAsignacion->has($equipo->service_tag)) {
                $this->avisos[] = "Equipo {$equipo->service_tag}: estado «asignado» sin asignación activa.";
            }

            if (! $asignado && $conAsignacion->has($equipo->service_tag)) {
                $this->avisos[] = "Equipo {$equipo->service_tag}: tiene una asignación activa pero su estado es «{$equipo->estado}».";
            }
        });
    }
}

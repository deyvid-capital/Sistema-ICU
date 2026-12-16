<?php

namespace Tests\Feature;

use App\Enums\EstadoCargador;
use App\Enums\EstadoEquipo;
use App\Models\AsignacionCargador;
use App\Models\AsignacionEquipo;
use App\Models\Cargador;
use App\Models\EntregaEquipo;
use App\Models\Equipo;
use App\Models\RecepcionEquipo;
use App\Services\Formularios\FormularioEquipoNumeroGenerator;
use Database\Seeders\MigracionEquiposSeeder;
use Database\Seeders\MigracionPersonalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Paso 4 de la migración de datos reales: hardware, equipos, cargadores y la
 * historia de entregas y recepciones desde database/data-originales.
 */
class MigracionEquiposSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MigracionPersonalSeeder::class);
    }

    public function test_migra_equipos_cargadores_y_su_historia(): void
    {
        $this->seed(MigracionEquiposSeeder::class);

        $this->assertSame(57, Equipo::query()->count());
        $this->assertSame(54, Cargador::query()->count());
        $this->assertSame(54, AsignacionCargador::query()->count());
        $this->assertSame(77, AsignacionEquipo::query()->count());
        $this->assertSame(77, EntregaEquipo::query()->count());
        $this->assertSame(36, RecepcionEquipo::query()->count());
        $this->assertTrue(Cargador::query()->get()->every(fn (Cargador $cargador): bool => $cargador->estado === EstadoCargador::Asignado));
    }

    public function test_cada_asignacion_cerrada_tiene_su_recepcion_con_la_misma_fecha(): void
    {
        $this->seed(MigracionEquiposSeeder::class);

        AsignacionEquipo::query()->with(['entrega', 'recepcion'])->get()->each(function (AsignacionEquipo $asignacion): void {
            $this->assertTrue($asignacion->entrega->fecha->equalTo($asignacion->fecha_inicio));

            if ($asignacion->fecha_fin !== null) {
                $this->assertTrue($asignacion->recepcion->fecha->equalTo($asignacion->fecha_fin));
            } else {
                $this->assertNull($asignacion->recepcion);
            }
        });
    }

    public function test_aplica_las_correcciones_de_la_historia(): void
    {
        $this->seed(MigracionEquiposSeeder::class);

        $deyvid = AsignacionEquipo::query()->whereHas('usuario', fn ($query) => $query->where('email', 'deyvid@capitalsafi.com'));

        $this->assertSame('2026-07-01', (clone $deyvid)->where('service_tag', 'J2XC8G3')->latest('fecha_inicio')->value('fecha_fin')?->toDateString());
        $this->assertSame('042-2026', (clone $deyvid)->where('service_tag', '67QQ2B3')->sole()->entrega->numero);
        $this->assertSame(1, AsignacionEquipo::query()->where('service_tag', '5MV33B3')->whereNull('fecha_fin')->count());
        $this->assertSame(0, AsignacionEquipo::query()->where('service_tag', 'DLKHKP2')->whereNull('fecha_fin')->count());
    }

    public function test_equipos_sin_tarjeta_de_video_y_estado_uso_tecnico(): void
    {
        $this->seed(MigracionEquiposSeeder::class);

        $this->assertNull(Equipo::query()->find('H64M72WH9D')?->gpu_id);
        $this->assertSame(EstadoEquipo::UsoTecnico, Equipo::query()->find('DLKHKP2')?->estado);
    }

    public function test_la_numeracion_sigue_despues_de_lo_migrado(): void
    {
        $this->seed(MigracionEquiposSeeder::class);

        $this->assertSame('043-2026', app(FormularioEquipoNumeroGenerator::class)->next(EntregaEquipo::class, 2026));
        $this->assertSame('035-2026', app(FormularioEquipoNumeroGenerator::class)->next(RecepcionEquipo::class, 2026));
    }

    public function test_se_puede_correr_dos_veces_sin_duplicar(): void
    {
        $this->seed(MigracionEquiposSeeder::class);
        $this->seed(MigracionEquiposSeeder::class);

        $this->assertSame(77, AsignacionEquipo::query()->count());
        $this->assertSame(77, EntregaEquipo::query()->count());
        $this->assertSame(54, AsignacionCargador::query()->count());
    }
}

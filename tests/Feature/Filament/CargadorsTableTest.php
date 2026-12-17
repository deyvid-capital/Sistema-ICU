<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Cargadors\Pages\ListCargadors;
use App\Models\AsignacionCargador;
use App\Models\AsignacionEquipo;
use App\Models\Cargador;
use App\Models\Equipo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class CargadorsTableTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn () => true);

        $this->actingAs(User::factory()->create());
    }

    public function test_la_columna_muestra_el_equipo_de_la_asignacion_vigente_y_su_usuario(): void
    {
        $usuario = User::factory()->create(['name' => 'Ana Pérez']);
        $equipo = Equipo::factory()->create([
            'service_tag' => 'ST-CON-USR',
            'nombre_equipo' => 'LAPTOP-USR',
        ]);
        $cargador = Cargador::factory()->create();

        AsignacionEquipo::factory()->create([
            'service_tag' => $equipo->service_tag,
            'usuario_id' => $usuario->id,
            'fecha_fin' => null,
        ]);
        AsignacionCargador::factory()->create([
            'serial_cargador' => $cargador->serial,
            'service_tag' => $equipo->service_tag,
            'fecha_fin' => null,
        ]);

        $equipoSinUsuario = Equipo::factory()->create([
            'service_tag' => 'ST-SIN-USR',
            'nombre_equipo' => 'LAPTOP-LIBRE',
        ]);
        $cargadorSinUsuario = Cargador::factory()->create();
        AsignacionCargador::factory()->create([
            'serial_cargador' => $cargadorSinUsuario->serial,
            'service_tag' => $equipoSinUsuario->service_tag,
            'fecha_fin' => null,
        ]);

        $equipoCerrado = Equipo::factory()->create([
            'service_tag' => 'ST-CERRADA',
            'nombre_equipo' => 'LAPTOP-VIEJA',
        ]);
        $cargadorCerrado = Cargador::factory()->create();
        AsignacionCargador::factory()->create([
            'serial_cargador' => $cargadorCerrado->serial,
            'service_tag' => $equipoCerrado->service_tag,
            'fecha_fin' => now()->toDateString(),
        ]);

        $this->assertSame([
            'equipo' => 'ST-CON-USR — LAPTOP-USR',
            'usuario' => 'Ana Pérez',
        ], $cargador->resumenAsignacionEquipo());
        $this->assertSame([
            'equipo' => 'ST-SIN-USR — LAPTOP-LIBRE',
            'usuario' => 'Sin usuario',
        ], $cargadorSinUsuario->resumenAsignacionEquipo());
        $this->assertSame([
            'equipo' => null,
            'usuario' => null,
        ], $cargadorCerrado->resumenAsignacionEquipo());

        Livewire::test(ListCargadors::class)
            ->assertCanSeeTableRecords([$cargador, $cargadorSinUsuario, $cargadorCerrado])
            ->assertSee('ST-CON-USR — LAPTOP-USR')
            ->assertSee('Ana Pérez')
            ->assertSee('ST-SIN-USR — LAPTOP-LIBRE')
            ->assertSee('Sin usuario')
            ->assertDontSee('ST-CERRADA')
            ->searchTable('Ana Pérez')
            ->assertCanSeeTableRecords([$cargador])
            ->assertCanNotSeeTableRecords([$cargadorSinUsuario, $cargadorCerrado]);
    }
}

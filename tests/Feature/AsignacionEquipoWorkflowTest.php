<?php

namespace Tests\Feature;

use App\Enums\EstadoEquipo;
use App\Models\EntregaEquipo;
use App\Models\Equipo;
use App\Models\User;
use App\Services\Asignaciones\AsignacionesEquipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El estado del equipo lo mantiene el gestor de entregas y recepciones
 * (antes AsignacionEquipoWorkflow).
 */
class AsignacionEquipoWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function gestor(): AsignacionesEquipo
    {
        return app(AsignacionesEquipo::class);
    }

    private function entregar(Equipo $equipo): EntregaEquipo
    {
        return $this->gestor()->entregar($equipo->service_tag, User::factory()->create()->id, [
            'fecha' => now()->subDays(5)->toDateString(),
        ]);
    }

    public function test_detects_active_equipo_assignment(): void
    {
        $equipo = Equipo::factory()->create(['estado' => EstadoEquipo::SinAsignar]);
        $entrega = $this->entregar($equipo);

        $this->assertTrue($this->gestor()->asignacionActiva($equipo->service_tag)->is($entrega->asignacion));
    }

    public function test_updates_estado_to_asignado(): void
    {
        $equipo = Equipo::factory()->create(['estado' => EstadoEquipo::SinAsignar]);

        $this->entregar($equipo);

        $this->assertSame(EstadoEquipo::Asignado, $equipo->fresh()->estado);
    }

    public function test_updates_estado_to_sin_asignar_when_received(): void
    {
        $equipo = Equipo::factory()->create(['estado' => EstadoEquipo::SinAsignar]);
        $entrega = $this->entregar($equipo);

        $this->gestor()->recibir($entrega->asignacion, ['fecha' => now()->toDateString()]);

        $this->assertSame(EstadoEquipo::SinAsignar, $equipo->fresh()->estado);
        $this->assertNull($this->gestor()->asignacionActiva($equipo->service_tag));
    }

    public function test_does_not_change_estado_when_blocked(): void
    {
        $equipo = Equipo::factory()->create(['estado' => EstadoEquipo::SinAsignar]);
        $entrega = $this->entregar($equipo);
        $equipo->fresh()->update(['estado' => EstadoEquipo::Resguardo]);

        $this->gestor()->recibir($entrega->asignacion, ['fecha' => now()->toDateString()]);

        $this->assertSame(EstadoEquipo::Resguardo, $equipo->fresh()->estado);
    }
}

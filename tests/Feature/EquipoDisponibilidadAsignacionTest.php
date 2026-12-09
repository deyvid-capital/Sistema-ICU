<?php

namespace Tests\Feature;

use App\Enums\EstadoEquipo;
use App\Models\Equipo;
use App\Models\User;
use App\Services\Asignaciones\AsignacionesEquipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Qué equipos se pueden entregar (antes la regla EquipoDisponibleParaAsignacion).
 */
class EquipoDisponibilidadAsignacionTest extends TestCase
{
    use RefreshDatabase;

    private function error(Equipo $equipo): ?string
    {
        return app(AsignacionesEquipo::class)->errorDispositivo($equipo->service_tag);
    }

    public function test_rejects_equipment_in_maintenance(): void
    {
        $equipo = Equipo::factory()->create(['estado' => EstadoEquipo::EnMantenimiento]);

        $this->assertStringContainsString('En mantenimiento', (string) $this->error($equipo));
    }

    public function test_rejects_equipment_in_resguardo(): void
    {
        $equipo = Equipo::factory()->create(['estado' => EstadoEquipo::Resguardo]);

        $this->assertStringContainsString('Resguardo', (string) $this->error($equipo));
    }

    public function test_rejects_equipment_already_delivered_and_says_to_whom(): void
    {
        $equipo = Equipo::factory()->create(['estado' => EstadoEquipo::SinAsignar]);
        $usuario = User::factory()->create(['name' => 'Ana Ruiz']);
        app(AsignacionesEquipo::class)->entregar($equipo->service_tag, $usuario->id, ['fecha' => now()->subDay()->toDateString()]);

        $error = (string) $this->error($equipo->fresh());

        $this->assertStringContainsString('Ana Ruiz', $error);
        $this->assertStringContainsString('Registra su recepción', $error);
    }

    public function test_allows_available_equipment_with_received_previous_delivery(): void
    {
        $equipo = Equipo::factory()->create(['estado' => EstadoEquipo::SinAsignar]);
        $entrega = app(AsignacionesEquipo::class)->entregar($equipo->service_tag, User::factory()->create()->id, ['fecha' => now()->subDays(5)->toDateString()]);
        app(AsignacionesEquipo::class)->recibir($entrega->asignacion, ['fecha' => now()->subDay()->toDateString()]);

        $this->assertNull($this->error($equipo->fresh()));
    }

    public function test_rejects_trashed_or_missing_equipment(): void
    {
        $equipo = Equipo::factory()->create(['estado' => EstadoEquipo::SinAsignar]);
        $equipo->delete();

        $this->assertStringContainsString('papelera', (string) $this->error($equipo));
        $this->assertNotNull(app(AsignacionesEquipo::class)->errorDispositivo('NO-EXISTE'));
    }
}

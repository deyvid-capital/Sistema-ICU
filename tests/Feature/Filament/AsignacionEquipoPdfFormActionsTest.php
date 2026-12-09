<?php

namespace Tests\Feature\Filament;

use App\Enums\EquipoFormularioPdfTipo;
use App\Enums\EstadoEquipo;
use App\Filament\Resources\EntregaEquipos\EntregaEquipoResource;
use App\Filament\Resources\EntregaEquipos\Pages\CreateEntregaEquipo;
use App\Filament\Resources\EntregaEquipos\Pages\EditEntregaEquipo;
use App\Jobs\GenerateEquipoFormularioPdfJob;
use App\Models\AsignacionEquipo;
use App\Models\Equipo;
use App\Models\User;
use App\Services\Asignaciones\AsignacionesEquipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * «Crear y generar PDF» desde la entrega, que ahora es el único formulario que
 * abre la asignación (antes desde el formulario de asignación).
 */
class AsignacionEquipoPdfFormActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        EntregaEquipoResource::skipAuthorization();
        config(['app.env' => 'local']);
        Gate::before(fn () => true);

        $this->actingAs(User::factory()->create());
    }

    public function test_create_and_generate_pdf_opens_asignacion_and_dispatches_job_for_entrega(): void
    {
        Bus::fake([GenerateEquipoFormularioPdfJob::class]);

        $equipo = Equipo::factory()->create(['estado' => EstadoEquipo::SinAsignar]);
        $usuario = User::factory()->create();

        Livewire::test(CreateEntregaEquipo::class)
            ->fillForm([
                'usuario_id' => $usuario->id,
                'service_tag' => $equipo->service_tag,
                'numero' => '020-2026',
                'fecha' => now()->toDateString(),
                'accesorios' => [],
            ])
            ->call('createAndGeneratePdf')
            ->assertHasNoFormErrors();

        $asignacion = AsignacionEquipo::query()
            ->where('service_tag', $equipo->service_tag)
            ->where('usuario_id', $usuario->id)
            ->first();

        $this->assertNotNull($asignacion);
        $this->assertNotNull($asignacion->entrega);

        Bus::assertDispatched(
            GenerateEquipoFormularioPdfJob::class,
            fn (GenerateEquipoFormularioPdfJob $job): bool => $job->record->is($asignacion->entrega)
                && $job->tipo === EquipoFormularioPdfTipo::Entrega,
        );
    }

    public function test_save_and_generate_pdf_works_for_received_entrega_when_equipo_was_delivered_again(): void
    {
        Bus::fake([GenerateEquipoFormularioPdfJob::class]);

        $equipo = Equipo::factory()->create(['estado' => EstadoEquipo::SinAsignar]);
        $gestor = app(AsignacionesEquipo::class);

        $antigua = $gestor->entregar($equipo->service_tag, User::factory()->create()->id, ['fecha' => now()->subMonths(2)->toDateString()]);
        $gestor->recibir($antigua->asignacion, ['fecha' => now()->subMonth()->toDateString()]);
        $gestor->entregar($equipo->service_tag, User::factory()->create()->id, ['fecha' => now()->subWeek()->toDateString()]);

        Livewire::test(EditEntregaEquipo::class, ['record' => $antigua->getKey()])
            ->fillForm(['observaciones' => 'Regenerar PDF histórico'])
            ->call('saveAndGeneratePdf')
            ->assertHasNoFormErrors()
            ->assertNotified();

        Bus::assertDispatched(
            GenerateEquipoFormularioPdfJob::class,
            fn (GenerateEquipoFormularioPdfJob $job): bool => $job->record->is($antigua)
                && $job->tipo === EquipoFormularioPdfTipo::Entrega,
        );
        $this->assertSame(EstadoEquipo::Asignado, $equipo->fresh()->estado);
    }

    public function test_save_and_generate_pdf_validates_required_fields(): void
    {
        Bus::fake([GenerateEquipoFormularioPdfJob::class]);

        $equipo = Equipo::factory()->create(['estado' => EstadoEquipo::SinAsignar]);
        $entrega = app(AsignacionesEquipo::class)->entregar($equipo->service_tag, User::factory()->create()->id, ['fecha' => now()->subDay()->toDateString()]);

        Livewire::test(EditEntregaEquipo::class, ['record' => $entrega->getKey()])
            ->fillForm(['fecha' => null])
            ->call('saveAndGeneratePdf')
            ->assertHasFormErrors(['fecha' => 'required']);

        Bus::assertNotDispatched(GenerateEquipoFormularioPdfJob::class);
    }
}

<?php

namespace Tests\Feature\Filament;

use App\Enums\EstadoEquipo;
use App\Filament\Resources\EntregaEquipos\EntregaEquipoResource;
use App\Filament\Resources\EntregaEquipos\Pages\CreateEntregaEquipo;
use App\Filament\Resources\EntregaEquipos\Pages\EditEntregaEquipo;
use App\Filament\Resources\RecepcionEquipos\Pages\CreateRecepcionEquipo;
use App\Filament\Resources\RecepcionEquipos\RecepcionEquipoResource;
use App\Models\AsignacionEquipo;
use App\Models\EntregaEquipo;
use App\Models\Equipo;
use App\Models\User;
use App\Services\Asignaciones\AsignacionesEquipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Validaciones de los formularios de entrega y recepción de equipos: los
 * errores del gestor aparecen bajo el campo antes de guardar.
 */
class EntregaRecepcionValidationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        EntregaEquipoResource::skipAuthorization();
        RecepcionEquipoResource::skipAuthorization();
        config(['app.env' => 'local']);
        Gate::before(fn () => true);

        $this->actingAs(User::factory()->create());
    }

    private function equipoLibre(): Equipo
    {
        return Equipo::factory()->create(['estado' => EstadoEquipo::SinAsignar]);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function formularioEntrega(array $datos = []): array
    {
        return [
            'usuario_id' => User::factory()->create()->id,
            'service_tag' => $this->equipoLibre()->service_tag,
            'numero' => '001-2026',
            'fecha' => now()->toDateString(),
            'accesorios' => [],
            ...$datos,
        ];
    }

    private function entregar(Equipo $equipo, string $fecha): EntregaEquipo
    {
        return app(AsignacionesEquipo::class)->entregar($equipo->service_tag, User::factory()->create()->id, ['fecha' => $fecha]);
    }

    public function test_it_creates_entrega_and_opens_asignacion_with_same_date(): void
    {
        $datos = $this->formularioEntrega(['numero' => '003-2026', 'accesorios' => ['mouse'], 'fecha' => now()->subDay()->toDateString()]);

        Livewire::test(CreateEntregaEquipo::class)
            ->fillForm($datos)
            ->call('create')
            ->assertHasNoFormErrors();

        $entrega = EntregaEquipo::query()->where('numero', '003-2026')->firstOrFail();

        $this->assertSame($datos['service_tag'], $entrega->asignacion->service_tag);
        $this->assertSame($datos['usuario_id'], $entrega->asignacion->usuario_id);
        $this->assertSame(now()->subDay()->toDateString(), $entrega->asignacion->fecha_inicio->toDateString());
        $this->assertSame(['mouse'], $entrega->accesorios);
        $this->assertSame(EstadoEquipo::Asignado, Equipo::find($datos['service_tag'])->estado);
    }

    public function test_it_rejects_equipo_already_delivered(): void
    {
        $equipo = $this->equipoLibre();
        $this->entregar($equipo, now()->subDays(3)->toDateString());

        Livewire::test(CreateEntregaEquipo::class)
            ->fillForm($this->formularioEntrega(['service_tag' => $equipo->service_tag]))
            ->call('create')
            ->assertHasFormErrors(['service_tag']);

        $this->assertSame(1, AsignacionEquipo::query()->count());
    }

    public function test_it_rejects_trashed_user(): void
    {
        $usuario = User::factory()->create();
        $usuario->delete();

        Livewire::test(CreateEntregaEquipo::class)
            ->fillForm($this->formularioEntrega(['usuario_id' => $usuario->id]))
            ->call('create')
            ->assertHasFormErrors(['usuario_id']);
    }

    public function test_it_rejects_future_entrega_date(): void
    {
        Livewire::test(CreateEntregaEquipo::class)
            ->fillForm($this->formularioEntrega(['fecha' => now()->addDay()->toDateString()]))
            ->call('create')
            ->assertHasFormErrors(['fecha']);

        $this->assertSame(0, AsignacionEquipo::query()->count());
    }

    public function test_it_rejects_invalid_numero_format(): void
    {
        Livewire::test(CreateEntregaEquipo::class)
            ->fillForm($this->formularioEntrega(['numero' => 'ENT-1001']))
            ->call('create')
            ->assertHasFormErrors(['numero']);
    }

    public function test_it_rejects_duplicate_numero(): void
    {
        EntregaEquipo::factory()->create(['numero' => '050-2026']);

        Livewire::test(CreateEntregaEquipo::class)
            ->fillForm($this->formularioEntrega(['numero' => '050-2026']))
            ->call('create')
            ->assertHasFormErrors(['numero']);
    }

    public function test_editing_entrega_date_moves_fecha_de_alta(): void
    {
        $entrega = $this->entregar($this->equipoLibre(), now()->subDays(5)->toDateString());

        Livewire::test(EditEntregaEquipo::class, ['record' => $entrega->getKey()])
            ->fillForm(['fecha' => now()->subDays(4)->toDateString()])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(now()->subDays(4)->toDateString(), $entrega->asignacion->fresh()->fecha_inicio->toDateString());
    }

    public function test_recepcion_closes_asignacion_with_same_date(): void
    {
        $equipo = $this->equipoLibre();
        $entrega = $this->entregar($equipo, now()->subDays(5)->toDateString());

        Livewire::test(CreateRecepcionEquipo::class)
            ->fillForm([
                'asignacion_id' => $entrega->asignacion_id,
                'numero' => '001-2026',
                'fecha' => now()->subDay()->toDateString(),
                'accesorios' => [],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(now()->subDay()->toDateString(), $entrega->asignacion->fresh()->fecha_fin->toDateString());
        $this->assertSame(EstadoEquipo::SinAsignar, $equipo->fresh()->estado);
    }

    public function test_recepcion_rejects_date_before_entrega(): void
    {
        $entrega = $this->entregar($this->equipoLibre(), now()->subDays(5)->toDateString());

        Livewire::test(CreateRecepcionEquipo::class)
            ->fillForm([
                'asignacion_id' => $entrega->asignacion_id,
                'numero' => '001-2026',
                'fecha' => now()->subDays(6)->toDateString(),
            ])
            ->call('create')
            ->assertHasFormErrors(['fecha']);

        $this->assertNull($entrega->asignacion->fresh()->fecha_fin);
    }

    public function test_recepcion_rejects_entrega_already_received(): void
    {
        $entrega = $this->entregar($this->equipoLibre(), now()->subDays(5)->toDateString());
        app(AsignacionesEquipo::class)->recibir($entrega->asignacion, ['fecha' => now()->subDays(2)->toDateString()]);

        Livewire::test(CreateRecepcionEquipo::class)
            ->fillForm([
                'asignacion_id' => $entrega->asignacion_id,
                'numero' => '002-2026',
                'fecha' => now()->toDateString(),
            ])
            ->call('create')
            ->assertHasFormErrors(['asignacion_id']);
    }
}

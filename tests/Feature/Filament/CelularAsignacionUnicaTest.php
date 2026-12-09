<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Celulares\Pages\EditCelular;
use App\Filament\Resources\Celulares\RelationManagers\CargadoresRelationManager;
use App\Filament\Resources\EntregaCelulars\Pages\CreateEntregaCelular;
use App\Filament\Resources\EntregaCelulars\Pages\EditEntregaCelular;
use App\Models\AsigCargadorCel;
use App\Models\AsigCelular;
use App\Models\CargadorCel;
use App\Models\Celular;
use App\Models\EntregaCelular;
use App\Models\User;
use App\Rules\CargadorCelSinAsignar;
use App\Services\Asignaciones\AsignacionesCelular;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Un celular no admite dos entregas abiertas y un cargador de celular
 * solo puede estar en un celular a la vez.
 */
class CelularAsignacionUnicaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn () => true);

        $this->actingAs(User::factory()->create());
    }

    private function entregar(Celular $celular, string $fecha): EntregaCelular
    {
        return app(AsignacionesCelular::class)->entregar($celular->id, User::factory()->create()->id, ['fecha' => $fecha]);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function crearEntrega(Celular $celular, array $datos = []): Testable
    {
        return Livewire::test(CreateEntregaCelular::class)
            ->fillForm([
                'celular_id' => $celular->id,
                'usuario_id' => User::factory()->create()->getKey(),
                'numero' => '090-2026',
                'fecha' => now()->toDateString(),
                ...$datos,
            ])
            ->call('create');
    }

    public function test_no_se_entrega_un_celular_que_ya_esta_entregado(): void
    {
        $celular = Celular::factory()->create();
        $this->entregar($celular, now()->subDays(3)->toDateString());

        $this->crearEntrega($celular)->assertHasFormErrors(['celular_id']);

        $this->assertSame(1, AsigCelular::query()->where('celular_id', $celular->id)->count());
    }

    public function test_se_entrega_un_celular_cuya_entrega_anterior_ya_se_recibio(): void
    {
        $celular = Celular::factory()->create();
        $anterior = $this->entregar($celular, now()->subDays(10)->toDateString());
        app(AsignacionesCelular::class)->recibir($anterior->asignacion, ['fecha' => now()->subDays(5)->toDateString()]);

        $this->crearEntrega($celular)->assertHasNoFormErrors();

        $this->assertSame(2, AsigCelular::query()->where('celular_id', $celular->id)->count());
    }

    public function test_una_entrega_nueva_no_puede_ser_anterior_a_la_ultima_recepcion(): void
    {
        $celular = Celular::factory()->create();
        $anterior = $this->entregar($celular, now()->subDays(10)->toDateString());
        app(AsignacionesCelular::class)->recibir($anterior->asignacion, ['fecha' => now()->subDays(5)->toDateString()]);

        $this->crearEntrega($celular, ['fecha' => now()->subDays(7)->toDateString()])
            ->assertHasFormErrors(['fecha']);
    }

    public function test_una_entrega_eliminada_no_bloquea_el_celular(): void
    {
        $celular = Celular::factory()->create();
        app(AsignacionesCelular::class)->eliminarEntrega($this->entregar($celular, now()->subDay()->toDateString()));

        $this->crearEntrega($celular)->assertHasNoFormErrors();
    }

    public function test_al_editar_la_entrega_el_celular_y_el_usuario_no_cambian(): void
    {
        $celular = Celular::factory()->create();
        $entrega = $this->entregar($celular, now()->subDays(10)->toDateString());
        $otro = Celular::factory()->create();

        Livewire::test(EditEntregaCelular::class, ['record' => $entrega->getKey()])
            ->assertFormFieldDisabled('celular_id')
            ->assertFormFieldDisabled('usuario_id')
            ->fillForm(['celular_id' => $otro->id, 'fecha' => now()->subDays(9)->toDateString()])
            ->call('save')
            ->assertHasNoFormErrors();

        $asignacion = $entrega->asignacion->fresh();
        $this->assertSame($celular->id, $asignacion->celular_id);
        $this->assertSame(now()->subDays(9)->toDateString(), $asignacion->fecha_inicio->toDateString());
    }

    public function test_el_formulario_solo_ofrece_cargadores_de_celular_sin_asignar(): void
    {
        $ocupado = AsigCargadorCel::factory()->create()->cargador;
        $libre = CargadorCel::factory()->create();
        $liberado = AsigCargadorCel::factory()->create();
        $liberado->delete();

        $this->cargadoresDe(Celular::factory()->create())
            ->mountAction(TestAction::make(CreateAction::class)->table())
            ->assertFormFieldExists('cargador_serial', 'mountedActionSchema0', function ($campo) use ($ocupado, $libre, $liberado): bool {
                $opciones = array_keys($campo->getOptions());

                return in_array($libre->serial, $opciones, true)
                    && in_array($liberado->cargador_serial, $opciones, true)
                    && ! in_array($ocupado->serial, $opciones, true);
            });
    }

    public function test_asigna_un_cargador_libre_al_celular(): void
    {
        $celular = Celular::factory()->create();
        $libre = CargadorCel::factory()->create();

        $this->cargadoresDe($celular)
            ->callAction(TestAction::make(CreateAction::class)->table(), data: [
                'cargador_serial' => $libre->serial,
                'fecha' => '2026-06-15',
                'motivo' => 'Entrega inicial',
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(AsigCargadorCel::class, [
            'celulares_id' => $celular->getKey(),
            'cargador_serial' => $libre->serial,
            'motivo' => 'Entrega inicial',
        ]);
    }

    public function test_no_se_asigna_un_cargador_de_celular_que_ya_esta_en_otro_celular(): void
    {
        $ocupado = AsigCargadorCel::factory()->create();

        $this->cargadoresDe(Celular::factory()->create())
            ->callAction(TestAction::make(CreateAction::class)->table(), data: [
                'cargador_serial' => $ocupado->cargador_serial,
                'fecha' => '2026-06-15',
            ])
            ->assertHasFormErrors(['cargador_serial']);

        $this->assertSame(1, AsigCargadorCel::query()->where('cargador_serial', $ocupado->cargador_serial)->count());
    }

    public function test_editar_una_asignacion_de_cargador_conserva_su_propio_cargador(): void
    {
        $asignacion = AsigCargadorCel::factory()->create(['motivo' => 'Original']);

        $this->cargadoresDe($asignacion->celular)
            ->mountAction(TestAction::make(EditAction::class)->table($asignacion))
            ->assertFormFieldExists(
                'cargador_serial',
                'mountedActionSchema0',
                fn ($campo): bool => array_key_exists($asignacion->cargador_serial, $campo->getOptions()),
            )
            ->setActionData(['motivo' => 'Corregido'])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $this->assertSame('Corregido', $asignacion->fresh()->motivo);
    }

    public function test_registra_un_cargador_nuevo_desde_el_selector(): void
    {
        $this->cargadoresDe(Celular::factory()->create())
            ->mountAction(TestAction::make(CreateAction::class)->table())
            ->callAction(TestAction::make('createOption')->schemaComponent('cargador_serial'), data: [
                'serial' => 'CEL-NUEVO-01',
                'modelo' => 'Samsung 25W',
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(CargadorCel::class, ['serial' => 'CEL-NUEVO-01', 'modelo' => 'Samsung 25W']);
    }

    public function test_no_registra_un_serial_que_ya_existe(): void
    {
        CargadorCel::factory()->create(['serial' => 'CEL-VIEJO']);

        $this->cargadoresDe(Celular::factory()->create())
            ->mountAction(TestAction::make(CreateAction::class)->table())
            ->callAction(TestAction::make('createOption')->schemaComponent('cargador_serial'), data: [
                'serial' => 'CEL-VIEJO',
            ])
            ->assertHasFormErrors(['serial' => 'unique']);
    }

    public function test_los_resources_de_cargadores_de_celular_ya_no_existen(): void
    {
        $this->assertFalse(class_exists('App\Filament\Resources\CargadorCels\CargadorCelResource'));
        $this->assertFalse(class_exists('App\Filament\Resources\AsigCargadorCels\AsigCargadorCelResource'));
    }

    public function test_los_mensajes_dicen_que_hacer(): void
    {
        $celular = Celular::factory()->create();
        $this->entregar($celular, now()->subDay()->toDateString());

        $this->assertStringContainsString('Registra su recepción', (string) app(AsignacionesCelular::class)->errorDispositivo($celular->id));
        $this->assertStringContainsString('ya está asignado', CargadorCelSinAsignar::MENSAJE);
    }

    private function cargadoresDe(Celular $celular): Testable
    {
        return Livewire::test(CargadoresRelationManager::class, ['ownerRecord' => $celular, 'pageClass' => EditCelular::class]);
    }
}

<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\AsigCelulars\Pages\CreateAsigCelular;
use App\Filament\Resources\AsigCelulars\Pages\EditAsigCelular;
use App\Filament\Resources\Celulares\Pages\EditCelular;
use App\Filament\Resources\Celulares\RelationManagers\CargadoresRelationManager;
use App\Models\AsigCargadorCel;
use App\Models\AsigCelular;
use App\Models\CargadorCel;
use App\Models\Celular;
use App\Models\User;
use App\Rules\CargadorCelSinAsignar;
use App\Rules\CelularDisponibleParaAsignacion;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Un celular no admite dos asignaciones activas y un cargador de celular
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

    public function test_no_se_asigna_un_celular_que_ya_tiene_una_asignacion_activa(): void
    {
        $activa = AsigCelular::factory()->create(['fecha_fin' => null]);

        Livewire::test(CreateAsigCelular::class)
            ->fillForm([
                'celular_id' => $activa->celular_id,
                'usuario_id' => User::factory()->create()->getKey(),
                'fecha_ini' => '2026-06-15',
            ])
            ->call('create')
            ->assertHasFormErrors(['celular_id'])
            ->assertNotified('No se puede asignar el celular');

        $this->assertSame(1, AsigCelular::query()->where('celular_id', $activa->celular_id)->count());
    }

    public function test_se_asigna_un_celular_cuya_asignacion_anterior_ya_se_cerro(): void
    {
        $cerrada = AsigCelular::factory()->create(['fecha_ini' => '2026-01-10', 'fecha_fin' => '2026-03-10']);

        Livewire::test(CreateAsigCelular::class)
            ->fillForm([
                'celular_id' => $cerrada->celular_id,
                'usuario_id' => User::factory()->create()->getKey(),
                'fecha_ini' => '2026-06-15',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(2, AsigCelular::query()->where('celular_id', $cerrada->celular_id)->count());
    }

    public function test_se_puede_registrar_una_asignacion_ya_cerrada_aunque_haya_otra_activa(): void
    {
        $activa = AsigCelular::factory()->create(['fecha_fin' => null]);

        Livewire::test(CreateAsigCelular::class)
            ->fillForm([
                'celular_id' => $activa->celular_id,
                'usuario_id' => User::factory()->create()->getKey(),
                'fecha_ini' => '2025-01-10',
                'fecha_fin' => '2025-03-10',
            ])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_una_asignacion_eliminada_no_bloquea_el_celular(): void
    {
        $eliminada = AsigCelular::factory()->create(['fecha_fin' => null]);
        $eliminada->delete();

        Livewire::test(CreateAsigCelular::class)
            ->fillForm([
                'celular_id' => $eliminada->celular_id,
                'usuario_id' => User::factory()->create()->getKey(),
                'fecha_ini' => '2026-06-15',
            ])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_editar_la_asignacion_activa_no_choca_consigo_misma_pero_no_puede_tomar_un_celular_ocupado(): void
    {
        $propia = AsigCelular::factory()->create(['fecha_ini' => '2026-01-10', 'fecha_fin' => null]);
        $ajena = AsigCelular::factory()->create(['fecha_fin' => null]);

        Livewire::test(EditAsigCelular::class, ['record' => $propia->getKey()])
            ->fillForm(['fecha_ini' => '2026-02-01'])
            ->call('save')
            ->assertHasNoFormErrors();

        Livewire::test(EditAsigCelular::class, ['record' => $propia->getKey()])
            ->fillForm(['celular_id' => $ajena->celular_id])
            ->call('save')
            ->assertHasFormErrors(['celular_id'])
            ->assertNotified('No se puede asignar el celular');

        $this->assertSame($propia->celular_id, $propia->fresh()->celular_id);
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

    public function test_no_registra_un_serial_que_existe_aunque_este_eliminado(): void
    {
        $eliminado = CargadorCel::factory()->create(['serial' => 'CEL-VIEJO']);
        $eliminado->delete();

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
        $this->assertStringContainsString('Ciérrela antes de crear una nueva', CelularDisponibleParaAsignacion::MENSAJE);
        $this->assertStringContainsString('ya está asignado', CargadorCelSinAsignar::MENSAJE);
    }

    private function cargadoresDe(Celular $celular): Testable
    {
        return Livewire::test(CargadoresRelationManager::class, ['ownerRecord' => $celular, 'pageClass' => EditCelular::class]);
    }
}

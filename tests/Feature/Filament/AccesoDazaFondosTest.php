<?php

namespace Tests\Feature\Filament;

use App\Enums\AmbienteDaza;
use App\Filament\Resources\AccesoDazas\Pages\CreateAccesoDaza;
use App\Filament\Resources\Users\Pages\ManageUserAccesos;
use App\Filament\Resources\Users\RelationManagers\AccesosDazaRelationManager;
use App\Models\AccesoDaza;
use App\Models\Fondo;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Los fondos DAZA se pueden crear, editar y eliminar directamente desde el
 * selector CrudSelect del formulario de acceso DAZA.
 */
class AccesoDazaFondosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn (): bool => true);

        $this->actingAs(User::factory()->create());
    }

    public function test_muestra_los_fondos_con_abreviatura_y_nombre(): void
    {
        Fondo::factory()->create(['codigo' => 'FC', 'nombre_completo' => 'Fondo de Caja']);
        Fondo::factory()->create(['codigo' => 'SINNOMBRE', 'nombre_completo' => null]);

        Livewire::test(CreateAccesoDaza::class)
            ->assertOk()
            ->assertSeeHtml('fi-crud-select')
            ->assertSee('FC — Fondo de Caja')
            ->assertSee('SINNOMBRE');
    }

    public function test_crea_un_fondo_desde_el_formulario_y_queda_seleccionado(): void
    {
        Livewire::test(CreateAccesoDaza::class)
            ->callAction(TestAction::make('createOption')->schemaComponent('fondo_id'), data: [
                'codigo' => ' FC ',
                'nombre_completo' => ' Fondo de Caja ',
                'descripcion' => 'Fondo abierto en bolivianos.',
            ])
            ->assertHasNoFormErrors()
            ->assertSchemaStateSet([
                'fondo_id' => (string) Fondo::query()->where('codigo', 'FC')->value('id_fondo'),
            ]);

        $this->assertDatabaseHas(Fondo::class, [
            'codigo' => 'FC',
            'nombre_completo' => 'Fondo de Caja',
            'descripcion' => 'Fondo abierto en bolivianos.',
        ]);
    }

    public function test_no_permite_abreviaturas_repetidas_sin_distinguir_mayusculas(): void
    {
        Fondo::factory()->create(['codigo' => 'FC', 'nombre_completo' => 'Fondo de Caja']);

        Livewire::test(CreateAccesoDaza::class)
            ->callAction(TestAction::make('createOption')->schemaComponent('fondo_id'), data: [
                'codigo' => ' fc ',
                'nombre_completo' => 'Otro fondo',
            ])
            ->assertHasFormErrors(['codigo']);

        $this->assertSame(1, Fondo::query()->count());
    }

    public function test_edita_un_fondo_existente_desde_el_selector(): void
    {
        $fondo = Fondo::factory()->create(['codigo' => 'FC', 'nombre_completo' => 'Fondo Inicial']);

        Livewire::test(CreateAccesoDaza::class)
            ->mountAction(TestAction::make('editOption')->schemaComponent('fondo_id')->arguments(['value' => (string) $fondo->getKey()]))
            ->assertActionDataSet(['codigo' => 'FC', 'nombre_completo' => 'Fondo Inicial'])
            ->setActionData([
                'codigo' => 'FC',
                'nombre_completo' => 'Fondo de Caja Actualizado',
            ])
            ->callMountedAction()
            ->assertNotified('Opción actualizada')
            ->assertSee('FC — Fondo de Caja Actualizado');

        $this->assertDatabaseHas(Fondo::class, [
            'id_fondo' => $fondo->getKey(),
            'nombre_completo' => 'Fondo de Caja Actualizado',
        ]);
    }

    public function test_no_permite_eliminar_un_fondo_usado_por_un_acceso_incluso_eliminado(): void
    {
        $acceso = AccesoDaza::factory()->create();
        $fondo = $acceso->fondo;
        $acceso->delete();

        Livewire::test(CreateAccesoDaza::class)
            ->callAction(TestAction::make('deleteOption')->schemaComponent('fondo_id')->arguments(['value' => (string) $fondo->getKey()]))
            ->assertStatus(403);

        $this->assertModelExists($fondo);
    }

    public function test_elimina_un_fondo_sin_accesos(): void
    {
        $fondo = Fondo::factory()->create();

        Livewire::test(CreateAccesoDaza::class)
            ->callAction(TestAction::make('deleteOption')->schemaComponent('fondo_id')->arguments(['value' => (string) $fondo->getKey()]))
            ->assertNotified('Opción eliminada');

        $this->assertModelMissing($fondo);
    }

    public function test_impide_asignar_el_mismo_fondo_y_ambiente_dos_veces_al_mismo_usuario(): void
    {
        $usuario = User::factory()->create();
        $fondo = Fondo::factory()->create();

        AccesoDaza::factory()->create([
            'usuario_id' => $usuario->getKey(),
            'fondo_id' => $fondo->getKey(),
            'ambiente' => AmbienteDaza::Produccion->value,
        ]);

        Livewire::test(CreateAccesoDaza::class)
            ->fillForm([
                'usuario_id' => $usuario->getKey(),
                'nivel_acceso' => 'Usuario Estándar',
                'fondo_id' => (string) $fondo->getKey(),
                'ambiente' => AmbienteDaza::Produccion->value,
                'estado' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['fondo_id']);
    }

    public function test_desde_la_ficha_del_usuario_se_asigna_con_el_nuevo_selector(): void
    {
        $usuario = User::factory()->create();
        $fondo = Fondo::factory()->create();

        Livewire::test(AccesosDazaRelationManager::class, [
            'ownerRecord' => $usuario,
            'pageClass' => ManageUserAccesos::class,
        ])
            ->callAction(TestAction::make(CreateAction::class)->table(), data: [
                'usuario_daza' => 'jperez',
                'nivel_acceso' => 'Usuario Estándar',
                'fondo_id' => (string) $fondo->getKey(),
                'ambiente' => AmbienteDaza::Produccion->value,
                'estado' => true,
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(AccesoDaza::class, [
            'usuario_id' => $usuario->getKey(),
            'fondo_id' => $fondo->getKey(),
            'ambiente' => AmbienteDaza::Produccion->value,
        ]);
    }
}

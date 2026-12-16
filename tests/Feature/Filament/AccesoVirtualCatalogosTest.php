<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\AccesoVirtuals\Pages\CreateAccesoVirtual;
use App\Filament\Resources\Users\Pages\ManageUserAccesos;
use App\Filament\Resources\Users\RelationManagers\AccesosVirtualRelationManager;
use App\Models\AccesoVirtual;
use App\Models\RecursoVpn;
use App\Models\User;
use App\Models\Virtual;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Máquinas virtuales y recursos VPN se gestionan desde el formulario de acceso
 * virtual (CrudSelect); ya no existen sus resources.
 */
class AccesoVirtualCatalogosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn (): bool => true);

        $this->actingAs(User::factory()->create());
    }

    public function test_los_resources_de_virtuales_y_vpn_ya_no_existen(): void
    {
        $this->assertFalse(class_exists('App\Filament\Resources\Virtuals\VirtualResource'));
        $this->assertFalse(class_exists('App\Filament\Resources\RecursoVpns\RecursoVpnResource'));
    }

    public function test_las_opciones_inactivas_se_muestran_marcadas(): void
    {
        Virtual::factory()->create(['maquina_virtual' => 'VM-ACTIVA', 'estado' => true]);
        Virtual::factory()->create(['maquina_virtual' => 'VM-VIEJA', 'estado' => false]);
        RecursoVpn::factory()->create(['nombre_vpn' => 'VPN-VIEJA', 'estado' => false]);

        Livewire::test(CreateAccesoVirtual::class)
            ->assertOk()
            ->assertSeeHtml('fi-crud-select')
            ->assertSee('VM-ACTIVA')
            ->assertDontSee('VM-ACTIVA (inactiva)')
            ->assertSee('VM-VIEJA (inactiva)')
            ->assertSee('VPN-VIEJA (inactivo)');
    }

    public function test_crea_una_maquina_virtual_desde_el_formulario_y_queda_seleccionada(): void
    {
        Livewire::test(CreateAccesoVirtual::class)
            ->callAction(TestAction::make('createOption')->schemaComponent('virtual_id'), data: [
                'maquina_virtual' => ' VM-NUEVA ',
                'estado' => true,
            ])
            ->assertHasNoFormErrors()
            ->assertSchemaStateSet(['virtual_id' => (string) Virtual::query()->where('maquina_virtual', 'VM-NUEVA')->value('id')]);

        $this->assertDatabaseHas(Virtual::class, ['maquina_virtual' => 'VM-NUEVA', 'estado' => true]);
    }

    public function test_no_permite_nombres_repetidos(): void
    {
        RecursoVpn::factory()->create(['nombre_vpn' => 'VPN-CONTA']);

        Livewire::test(CreateAccesoVirtual::class)
            ->callAction(TestAction::make('createOption')->schemaComponent('vpn_id'), data: [
                'nombre_vpn' => 'vpn-conta',
            ])
            ->assertHasFormErrors(['nombre_vpn']);

        $this->assertSame(1, RecursoVpn::query()->count());
    }

    public function test_editar_permite_desactivar_y_luego_aparece_marcada(): void
    {
        $virtual = Virtual::factory()->create(['maquina_virtual' => 'VM-01', 'estado' => true]);

        Livewire::test(CreateAccesoVirtual::class)
            ->mountAction(TestAction::make('editOption')->schemaComponent('virtual_id')->arguments(['value' => (string) $virtual->getKey()]))
            ->setActionData(['estado' => false])
            ->callMountedAction()
            ->assertNotified('Opción actualizada')
            ->assertSee('VM-01 (inactiva)');

        $this->assertFalse($virtual->fresh()->estado);
    }

    public function test_no_permite_eliminar_una_maquina_usada_por_un_acceso_eliminado(): void
    {
        $acceso = AccesoVirtual::factory()->create();
        $virtual = $acceso->virtual;
        $acceso->delete();

        Livewire::test(CreateAccesoVirtual::class)
            ->callAction(TestAction::make('deleteOption')->schemaComponent('virtual_id')->arguments(['value' => (string) $virtual->getKey()]))
            ->assertStatus(403);

        $this->assertModelExists($virtual);
    }

    public function test_elimina_un_recurso_vpn_sin_accesos(): void
    {
        $vpn = RecursoVpn::factory()->create();

        Livewire::test(CreateAccesoVirtual::class)
            ->callAction(TestAction::make('deleteOption')->schemaComponent('vpn_id')->arguments(['value' => (string) $vpn->getKey()]))
            ->assertNotified('Opción eliminada');

        $this->assertModelMissing($vpn);
    }

    public function test_desde_la_ficha_del_usuario_se_asigna_con_el_nuevo_selector(): void
    {
        $usuario = User::factory()->create();
        $virtual = Virtual::factory()->create(['estado' => true]);

        Livewire::test(AccesosVirtualRelationManager::class, ['ownerRecord' => $usuario, 'pageClass' => ManageUserAccesos::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), data: [
                'virtual_id' => (string) $virtual->getKey(),
                'estado' => true,
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(AccesoVirtual::class, ['usuario_id' => $usuario->getKey(), 'virtual_id' => $virtual->getKey()]);
    }

    public function test_se_puede_asignar_solo_una_vpn_sin_maquina_virtual(): void
    {
        $usuario = User::factory()->create();
        $vpn = RecursoVpn::factory()->create();

        Livewire::test(CreateAccesoVirtual::class)
            ->fillForm(['usuario_id' => $usuario->getKey(), 'vpn_id' => (string) $vpn->getKey(), 'estado' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(AccesoVirtual::class, ['usuario_id' => $usuario->getKey(), 'virtual_id' => null, 'vpn_id' => $vpn->getKey()]);
    }

    public function test_exige_maquina_virtual_o_vpn(): void
    {
        Livewire::test(CreateAccesoVirtual::class)
            ->fillForm(['usuario_id' => User::factory()->create()->getKey(), 'estado' => true])
            ->call('create')
            ->assertHasFormErrors(['virtual_id' => 'required_without', 'vpn_id' => 'required_without']);

        $this->assertSame(0, AccesoVirtual::query()->count());
    }

    public function test_no_repite_la_misma_vpn_sin_maquina_virtual(): void
    {
        $usuario = User::factory()->create();
        $vpn = RecursoVpn::factory()->create();
        AccesoVirtual::query()->create(['usuario_id' => $usuario->getKey(), 'virtual_id' => null, 'vpn_id' => $vpn->getKey(), 'estado' => true]);

        Livewire::test(CreateAccesoVirtual::class)
            ->fillForm(['usuario_id' => $usuario->getKey(), 'vpn_id' => (string) $vpn->getKey(), 'estado' => true])
            ->call('create')
            ->assertHasFormErrors(['vpn_id']);

        $this->assertSame(1, AccesoVirtual::query()->count());
    }
}

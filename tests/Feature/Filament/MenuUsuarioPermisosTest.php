<?php

namespace Tests\Feature\Filament;

use App\Enums\PermisoMenuUsuario;
use App\Models\User;
use CapitalSafi\Apariencia\Filament\Pages\ManageAppearance;
use CapitalSafi\Apariencia\Filament\Pages\MyAppearance;
use CapitalSafi\Apariencia\Models\StudioUserPreference;
use CapitalSafi\Apariencia\Support\StudioPreferences;
use CapitalSafi\Breezy\Pages\MyProfilePage;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use SistemaIcu\Documentacion\Filament\Pages\Inicio as GuiaInicio;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Las opciones personales del menú de usuario solo existen para quien tiene su permiso.
 */
class MenuUsuarioPermisosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
    }

    /**
     * @param  list<PermisoMenuUsuario>  $permisos
     */
    private function entrarCon(array $permisos): User
    {
        $role = Role::findOrCreate('rol-'.md5(serialize($permisos)), 'web');
        $role->syncPermissions(array_map(fn (PermisoMenuUsuario $permiso): Permission => Permission::findOrCreate($permiso->value, 'web'), $permisos));

        $usuario = User::factory()->create()->assignRole($role);
        $this->actingAs($usuario);

        return $usuario;
    }

    public function test_sin_permisos_no_ve_ninguna_opcion_personal(): void
    {
        $this->entrarCon([]);

        $this->assertFalse(MyProfilePage::canAccess());
        $this->assertFalse(MyAppearance::canAccess());
        $this->assertFalse(ManageAppearance::canAccess());

        $this->get(MyProfilePage::getUrl())->assertForbidden();
        $this->get(MyAppearance::getUrl())->assertForbidden();
        $this->get(ManageAppearance::getUrl())->assertForbidden();
        $this->get(GuiaInicio::getUrl(panel: 'guia'))->assertForbidden();
    }

    public function test_cada_permiso_abre_solo_su_opcion(): void
    {
        $this->entrarCon([PermisoMenuUsuario::MiPerfil, PermisoMenuUsuario::GuiaUsuario]);

        $this->get(MyProfilePage::getUrl())->assertSuccessful();
        $this->get(GuiaInicio::getUrl(panel: 'guia'))->assertSuccessful();

        $this->assertFalse(MyAppearance::canAccess());
        $this->assertFalse(ManageAppearance::canAccess());
    }

    public function test_apariencia_del_panel_con_su_permiso_sin_ser_super_admin(): void
    {
        $this->entrarCon([PermisoMenuUsuario::AparienciaPanel, PermisoMenuUsuario::MiApariencia]);

        $this->get(ManageAppearance::getUrl())->assertSuccessful();
        $this->get(MyAppearance::getUrl())->assertSuccessful();
    }

    public function test_el_menu_de_usuario_muestra_solo_lo_permitido(): void
    {
        $this->entrarCon([PermisoMenuUsuario::MiApariencia]);

        $this->get(MyAppearance::getUrl())
            ->assertSuccessful()
            ->assertSee(MyAppearance::getUrl())
            ->assertDontSee(MyProfilePage::getUrl())
            ->assertDontSee(ManageAppearance::getUrl())
            ->assertDontSee(GuiaInicio::getUrl(panel: 'guia'));
    }

    public function test_sin_permiso_se_ignora_la_apariencia_propia_guardada(): void
    {
        $usuario = $this->entrarCon([]);
        StudioUserPreference::query()->create(['user_id' => $usuario->id, 'data' => ['primary' => '#ff0000']]);

        $this->assertSame([], app(StudioPreferences::class)->userOverrides());
    }

    public function test_con_permiso_se_aplica_la_apariencia_propia_guardada(): void
    {
        $usuario = $this->entrarCon([PermisoMenuUsuario::MiApariencia]);
        StudioUserPreference::query()->create(['user_id' => $usuario->id, 'data' => ['primary' => '#ff0000']]);

        $this->assertSame(['primary' => '#ff0000'], app(StudioPreferences::class)->userOverrides());
    }

    public function test_el_seeder_de_permisos_los_crea_y_solo_super_admin_los_recibe(): void
    {
        $this->seed(RolesPermissionsSeeder::class);

        foreach (PermisoMenuUsuario::cases() as $permiso) {
            $this->assertTrue(Permission::query()->where('name', $permiso->value)->exists(), $permiso->value);
            $this->assertTrue(Role::findByName('super_admin', 'web')->hasPermissionTo($permiso->value));
            $this->assertFalse(Role::findByName('consultoria', 'web')->hasPermissionTo($permiso->value));
        }
    }
}

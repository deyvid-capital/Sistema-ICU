<?php

namespace Tests\Feature\Filament;

use App\Enums\PermisoSeguridadUsuario;
use App\Filament\Resources\Users\Pages\ManageUserAccesos;
use App\Filament\Resources\Users\Pages\ManageUserRecursos;
use App\Filament\Resources\Users\Pages\ManageUserSeguridad;
use App\Filament\Resources\Users\Pages\ManageUserSoftware;
use App\Filament\Resources\Users\RelationManagers\SoftwareExcepcionesRelationManager;
use App\Filament\Resources\Users\UserResource;
use App\Models\SoftwareExc;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SeguridadPermisosPorPestanaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        UserResource::skipAuthorization(false);

        Artisan::call('shield:generate', [
            '--all' => true,
            '--panel' => 'admin',
            '--option' => 'permissions',
            '--ignore-existing-policies' => true,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web'])
            ->syncPermissions(Permission::query()->get());

        // Siempre hay un super_admin activo; sin él la protección rechaza todo guardado.
        User::factory()->conRol('super_admin')->create();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
    }

    /**
     * @param  list<string>  $permisos
     */
    private function usuarioCon(array $permisos): User
    {
        $role = Role::findOrCreate('rol-'.md5(implode(',', $permisos)), 'web');
        $role->syncPermissions(['ViewAny:User', 'View:User', 'Update:User', ...$permisos]);

        return User::factory()->create()->assignRole($role);
    }

    public function test_cada_pestana_aparece_solo_con_su_permiso(): void
    {
        $actor = $this->usuarioCon([PermisoSeguridadUsuario::Sesiones->value, PermisoSeguridadUsuario::Fortitoken->value]);
        $objetivo = User::factory()->create();

        $this->actingAs($actor)
            ->get(UserResource::getUrl('seguridad', ['record' => $objetivo]))
            ->assertSuccessful()
            ->assertSee('Sesiones')
            ->assertSee('FortiToken')
            ->assertDontSee('Acceso habilitado')
            ->assertDontSee('Exigir 2FA a este usuario')
            ->assertDontSee('Sin al menos un rol');
    }

    public function test_sin_permiso_de_acceso_no_puede_forzar_el_estado_desde_el_navegador(): void
    {
        $actor = $this->usuarioCon([PermisoSeguridadUsuario::Notificaciones->value]);
        $objetivo = User::factory()->create(['acceso_habilitado' => true]);

        $this->actingAs($actor);

        Livewire::test(ManageUserSeguridad::class, ['record' => $objetivo->id])
            ->set('data.acceso_habilitado', false)
            ->set('data.tipo_acceso', 'definido')
            ->set('data.acceso_expira_at', now()->addDay()->toDateTimeString())
            ->call('save');

        $objetivo->refresh();

        $this->assertTrue($objetivo->acceso_habilitado);
        $this->assertNull($objetivo->acceso_expira_at);
    }

    public function test_sin_permiso_de_notificaciones_no_se_guardan_preferencias(): void
    {
        $actor = $this->usuarioCon([PermisoSeguridadUsuario::Acceso->value]);
        $objetivo = User::factory()->create();

        $this->actingAs($actor);

        Livewire::test(ManageUserSeguridad::class, ['record' => $objetivo->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(0, $objetivo->notificationPreferences()->count());
    }

    public function test_con_permiso_de_roles_asigna_roles_a_otro_usuario(): void
    {
        $actor = $this->usuarioCon([PermisoSeguridadUsuario::Roles->value]);
        $objetivo = User::factory()->create();
        $operador = Role::findOrCreate('operador', 'web');

        $this->actingAs($actor);

        Livewire::test(ManageUserSeguridad::class, ['record' => $objetivo->id])
            ->fillForm(['roles' => [$operador->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($objetivo->fresh()->hasRole('operador'));
    }

    public function test_sin_ser_super_admin_no_puede_dar_super_admin(): void
    {
        $actor = $this->usuarioCon([PermisoSeguridadUsuario::Roles->value]);
        $objetivo = User::factory()->create();
        $superAdmin = Role::findByName('super_admin', 'web');

        $this->actingAs($actor);

        Livewire::test(ManageUserSeguridad::class, ['record' => $objetivo->id])
            ->set('data.roles', [(string) $superAdmin->id])
            ->call('save');

        $this->assertFalse($objetivo->fresh()->hasRole('super_admin'));
    }

    public function test_sin_ser_super_admin_no_puede_quitar_super_admin(): void
    {
        $actor = $this->usuarioCon([PermisoSeguridadUsuario::Roles->value]);
        $objetivo = User::factory()->conRol('super_admin')->create();
        $operador = Role::findOrCreate('operador', 'web');

        $this->actingAs($actor);

        Livewire::test(ManageUserSeguridad::class, ['record' => $objetivo->id])
            ->set('data.roles', [(string) $operador->id])
            ->call('save');

        $this->assertTrue($objetivo->fresh()->hasRole('super_admin'));
    }

    public function test_sin_ser_super_admin_no_puede_cambiar_sus_propios_roles(): void
    {
        $actor = $this->usuarioCon([PermisoSeguridadUsuario::Roles->value]);
        $otroRol = Role::findOrCreate('operador', 'web');
        $rolesAntes = $actor->roles()->pluck('id')->all();

        $this->actingAs($actor);

        Livewire::test(ManageUserSeguridad::class, ['record' => $actor->id])
            ->set('data.roles', [...array_map('strval', $rolesAntes), (string) $otroRol->id])
            ->call('save');

        $this->assertFalse($actor->fresh()->hasRole('operador'));
    }

    public function test_secciones_de_la_ficha_se_ocultan_sin_permisos_de_sus_tablas(): void
    {
        $actor = $this->usuarioCon([]);
        $objetivo = User::factory()->create();

        $this->actingAs($actor);

        foreach (['software', 'accesos', 'recursos'] as $pagina) {
            $this->get(UserResource::getUrl($pagina, ['record' => $objetivo]))->assertForbidden();
        }

        $this->get(UserResource::getUrl('edit', ['record' => $objetivo]))
            ->assertSuccessful()
            ->assertDontSee('Software y licencias')
            ->assertDontSee(UserResource::getUrl('recursos', ['record' => $objetivo]));

        $this->assertFalse(ManageUserSoftware::canAccess(['record' => $objetivo]));
        $this->assertFalse(ManageUserAccesos::canAccess(['record' => $objetivo]));
        $this->assertFalse(ManageUserRecursos::canAccess(['record' => $objetivo]));
    }

    public function test_seccion_aparece_con_el_permiso_de_una_sola_tabla(): void
    {
        $actor = $this->usuarioCon(['ViewAny:LicenciaUsuario']);
        $objetivo = User::factory()->create();

        $this->actingAs($actor)
            ->get(UserResource::getUrl('software', ['record' => $objetivo]))
            ->assertSuccessful();

        $this->assertFalse(ManageUserAccesos::canAccess(['record' => $objetivo]));
    }

    public function test_aprobador_sin_permiso_no_ve_las_excepciones_en_la_ficha(): void
    {
        $actor = $this->usuarioCon([]);
        $objetivo = User::factory()->create();
        SoftwareExc::factory()->create(['usuario_id' => $objetivo->id, 'aprobador_id' => $actor->id]);

        $this->actingAs($actor);

        $this->assertFalse(SoftwareExcepcionesRelationManager::canViewForRecord($objetivo, ManageUserSoftware::class));
        $this->assertFalse(ManageUserSoftware::canAccess(['record' => $objetivo]));
    }

    public function test_con_permiso_ve_las_excepciones_en_la_ficha(): void
    {
        $actor = $this->usuarioCon(['ViewAny:SoftwareExc']);
        $objetivo = User::factory()->create();

        $this->actingAs($actor);

        $this->assertTrue(SoftwareExcepcionesRelationManager::canViewForRecord($objetivo, ManageUserSoftware::class));
        $this->assertTrue(ManageUserSoftware::canAccess(['record' => $objetivo]));
    }

    public function test_super_admin_unico_puede_guardar_su_propia_seguridad(): void
    {
        Role::findByName('super_admin', 'web')->users()->each(fn (User $user) => $user->removeRole('super_admin'));
        $admin = User::factory()->conRol('super_admin')->create(['requiere_2fa' => false]);

        $this->actingAs($admin);

        Livewire::test(ManageUserSeguridad::class, ['record' => $admin->id])
            ->fillForm(['requiere_2fa' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($admin->fresh()->requiere_2fa);
        $this->assertTrue($admin->fresh()->hasRole('super_admin'));
    }

    public function test_sin_ser_super_admin_no_cambia_otros_roles_de_un_super_admin(): void
    {
        $actor = $this->usuarioCon([PermisoSeguridadUsuario::Roles->value]);
        $objetivo = User::factory()->conRol('super_admin')->create();
        $operador = Role::findOrCreate('operador', 'web');
        $superAdmin = Role::findByName('super_admin', 'web');

        $this->actingAs($actor);

        Livewire::test(ManageUserSeguridad::class, ['record' => $objetivo->id])
            ->set('data.roles', [(string) $superAdmin->id, (string) $operador->id])
            ->call('save');

        $this->assertFalse($objetivo->fresh()->hasRole('operador'));
    }
}

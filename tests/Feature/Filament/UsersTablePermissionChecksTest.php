<?php

namespace Tests\Feature\Filament;

use App\Enums\PermisoSeguridadUsuario;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UsersTablePermissionChecksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        UserResource::skipAuthorization(false);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        foreach (['ViewAny:User', 'View:User', 'Update:User', 'Delete:User', ...array_column(PermisoSeguridadUsuario::cases(), 'value')] as $permiso) {
            Permission::findOrCreate($permiso, 'web');
        }
    }

    private function usuarioConPermisos(array $permisos): User
    {
        $role = Role::findOrCreate('rol-'.md5(implode(',', $permisos)), 'web');
        $role->syncPermissions($permisos);

        return User::factory()->create()->assignRole($role);
    }

    public function test_con_permiso_de_acceso_ve_las_acciones_de_seguridad(): void
    {
        $actor = $this->usuarioConPermisos(['ViewAny:User', 'View:User', 'Update:User', 'ManageAccess:User']);
        $objetivo = User::factory()->create();

        $this->actingAs($actor);

        Livewire::test(ListUsers::class)
            ->assertActionVisible(TestAction::make('seguridad')->table($objetivo))
            ->assertActionVisible(TestAction::make('toggleAcceso')->table($objetivo));
    }

    public function test_solo_con_sesiones_ve_seguridad_pero_no_cambia_el_acceso(): void
    {
        $actor = $this->usuarioConPermisos(['ViewAny:User', 'View:User', 'Update:User', 'ManageSessions:User']);
        $objetivo = User::factory()->create();

        $this->actingAs($actor);

        Livewire::test(ListUsers::class)
            ->assertActionVisible(TestAction::make('seguridad')->table($objetivo))
            ->assertActionHidden(TestAction::make('toggleAcceso')->table($objetivo))
            ->assertActionHidden(TestAction::make('habilitarAcceso')->table()->bulk())
            ->assertActionVisible(TestAction::make('cerrarSesiones')->table()->bulk());
    }

    public function test_sin_permisos_de_seguridad_no_ve_las_acciones_de_seguridad(): void
    {
        $actor = $this->usuarioConPermisos(['ViewAny:User', 'View:User', 'Update:User']);
        $objetivo = User::factory()->create();

        $this->actingAs($actor);

        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('seguridad')->table($objetivo))
            ->assertActionHidden(TestAction::make('toggleAcceso')->table($objetivo));
    }

    public function test_sin_permiso_de_borrar_no_ve_eliminar(): void
    {
        $actor = $this->usuarioConPermisos(['ViewAny:User', 'View:User', 'Update:User']);
        $objetivo = User::factory()->create();

        $this->actingAs($actor);

        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('delete')->table($objetivo));
    }

    public function test_permisos_de_seguridad_se_evaluan_una_vez_y_no_por_fila(): void
    {
        $actor = $this->usuarioConPermisos(['ViewAny:User', 'View:User', 'Update:User', 'ManageAccess:User']);
        User::factory()->count(25)->create();

        $this->actingAs($actor);

        $evaluaciones = 0;
        Gate::after(function ($user, string $ability) use (&$evaluaciones): void {
            if (PermisoSeguridadUsuario::tryFrom($ability) !== null) {
                $evaluaciones++;
            }
        });

        Livewire::test(ListUsers::class)->assertSuccessful();

        // Una pasada por los 6 permisos + acceso + sesiones, no 25 filas × N.
        $this->assertLessThanOrEqual(3 * (count(PermisoSeguridadUsuario::cases()) + 2), $evaluaciones);
    }

    public function test_con_permiso_de_roles_tiene_la_columna_rol_oculta_por_defecto(): void
    {
        $actor = $this->usuarioConPermisos(['ViewAny:User', 'View:User', 'ManageRoles:User']);
        $objetivo = User::factory()->create();
        $objetivo->assignRole(Role::findOrCreate('registrador', 'web'));

        $this->actingAs($actor);

        Livewire::test(ListUsers::class)
            ->assertTableColumnVisible('roles.name')
            ->assertTableColumnStateSet('roles.name', ['registrador'], $objetivo);

        $this->assertTrue(
            Livewire::test(ListUsers::class)->instance()->getTable()->getColumn('roles.name')->isToggledHiddenByDefault(),
        );
    }

    public function test_sin_permiso_de_roles_no_tiene_la_columna_rol(): void
    {
        $actor = $this->usuarioConPermisos(['ViewAny:User', 'View:User', 'ManageSessions:User']);

        $this->actingAs($actor);

        Livewire::test(ListUsers::class)
            ->assertTableColumnHidden('roles.name');
    }
}

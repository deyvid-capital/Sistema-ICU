<?php

namespace Tests\Feature\Filament;

use App\Enums\PermisoSeguridadUsuario;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use CapitalSafi\Shield\Facades\FilamentShield;
use CapitalSafi\Shield\Resources\Roles\Pages\EditRole;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SeguridadPageTest extends TestCase
{
    use RefreshDatabase;

    private function generarPermisos(): void
    {
        Artisan::call('shield:generate', [
            '--all' => true,
            '--panel' => 'admin',
            '--option' => 'permissions',
            '--ignore-existing-policies' => true,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function crearSuperAdmin(): User
    {
        $this->generarPermisos();

        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $role->syncPermissions(Permission::query()->get());

        $admin = User::factory()->create();
        $admin->assignRole($role);

        return $admin;
    }

    public function test_super_admin_ve_la_pagina_de_seguridad_con_pestanas(): void
    {
        $admin = $this->crearSuperAdmin();
        $objetivo = User::factory()->create();

        $this->actingAs($admin)
            ->get(UserResource::getUrl('seguridad', ['record' => $objetivo], panel: 'admin'))
            ->assertSuccessful()
            ->assertSee('Acceso')
            ->assertSee('Roles')
            ->assertSee('Sesiones')
            ->assertSee('Notificaciones');
    }

    public function test_usuario_sin_permiso_no_accede_a_la_pagina_de_seguridad(): void
    {
        $role = Role::firstOrCreate(['name' => 'operador', 'guard_name' => 'web']);
        $sinPermiso = User::factory()->create();
        $sinPermiso->assignRole($role);
        $objetivo = User::factory()->create();

        $this->actingAs($sinPermiso)
            ->get(UserResource::getUrl('seguridad', ['record' => $objetivo], panel: 'admin'))
            ->assertForbidden();
    }

    public function test_seguridad_es_un_grupo_de_permisos_propio_del_recurso_usuario(): void
    {
        $this->generarPermisos();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->assertNotContains(
            'ManageSecurity:User',
            FilamentShield::getResourcePermissions(UserResource::class) ?? [],
        );

        foreach (PermisoSeguridadUsuario::cases() as $permiso) {
            $this->assertArrayHasKey($permiso->value, FilamentShield::getCustomPermissions() ?? []);
            $this->assertDatabaseHas('permissions', ['name' => $permiso->value, 'guard_name' => 'web']);
        }
    }

    public function test_seeder_asigna_los_permisos_de_seguridad_al_super_admin(): void
    {
        $admin = User::factory()->create(['email' => 'ti@capitalsafi.com']);

        $this->seed(RolesPermissionsSeeder::class);

        $admin->refresh();
        $admin->unsetRelation('roles');
        $admin->unsetRelation('permissions');

        $this->assertTrue($admin->hasRole('super_admin'));

        foreach (PermisoSeguridadUsuario::cases() as $permiso) {
            $this->assertTrue($admin->hasPermissionTo($permiso->value), $permiso->value);
        }

        $this->assertTrue($admin->can('manageSecurity', User::class));
    }

    public function test_marcar_permisos_del_recurso_usuario_no_basta_para_seguridad(): void
    {
        $this->generarPermisos();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $role = Role::firstOrCreate(['name' => 'admin_ti', 'guard_name' => 'web']);
        $role->syncPermissions(FilamentShield::getResourcePermissions(UserResource::class) ?? []);

        $usuario = User::factory()->create();
        $usuario->assignRole($role);
        $objetivo = User::factory()->create();

        $this->assertFalse($usuario->can('manageSecurity', User::class));

        $this->actingAs($usuario)
            ->get(UserResource::getUrl('seguridad', ['record' => $objetivo], panel: 'admin'))
            ->assertForbidden();
    }

    public function test_guardar_rol_en_shield_conserva_los_permisos_de_seguridad(): void
    {
        $admin = $this->crearSuperAdmin();
        $role = Role::findByName('super_admin');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();

        $this->actingAs($admin);

        Livewire::test(EditRole::class, ['record' => $role->getKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermisoSeguridadUsuario::cases() as $permiso) {
            $this->assertTrue($role->fresh()->hasPermissionTo($permiso->value), $permiso->value);
        }

        $this->assertTrue($admin->fresh()->can('manageSecurity', User::class));
    }
}

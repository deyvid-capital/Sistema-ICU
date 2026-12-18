<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Plugin;

use CapitalSafi\Shield\Resources\Roles\Pages\CreateRole;
use CapitalSafi\Shield\Resources\Roles\Pages\EditRole;
use CapitalSafi\Shield\Resources\Roles\Pages\ListRoles;
use CapitalSafi\Shield\Resources\Roles\Pages\ViewRole;
use CapitalSafi\Shield\Resources\Roles\RoleResource;
use CapitalSafi\Shield\Support\Utils;
use CapitalSafi\Shield\Tests\Fixtures\AdminPanelProvider;
use CapitalSafi\Shield\Tests\Fixtures\Models\User;
use CapitalSafi\Shield\Tests\TestCase;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ViewRecord;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleResourceTest extends TestCase
{
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->register(AdminPanelProvider::class);

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    #[Test]
    public function resource_configuration_has_correct_model(): void
    {
        $this->assertSame(Role::class, RoleResource::getModel());
    }

    #[Test]
    public function resource_configuration_has_record_title_attribute_defined(): void
    {
        $reflection = new ReflectionClass(RoleResource::class);
        $property = $reflection->getProperty('recordTitleAttribute');

        $this->assertSame('name', $property->getDefaultValue());
    }

    #[Test]
    public function resource_configuration_has_all_required_pages(): void
    {
        $pages = RoleResource::getPages();

        foreach (['index', 'create', 'view', 'edit'] as $key) {
            $this->assertArrayHasKey($key, $pages);
        }

        $this->assertSame(ListRoles::class, $pages['index']->getPage());
        $this->assertSame(CreateRole::class, $pages['create']->getPage());
        $this->assertSame(ViewRole::class, $pages['view']->getPage());
        $this->assertSame(EditRole::class, $pages['edit']->getPage());
    }

    #[Test]
    public function resource_configuration_can_get_slug(): void
    {
        $slug = RoleResource::getSlug();

        $this->assertIsString($slug);
        $this->assertSame(Utils::getResourceSlug(), $slug);
    }

    #[Test]
    public function resource_configuration_can_get_cluster(): void
    {
        $cluster = RoleResource::getCluster();

        $this->assertSame(Utils::getResourceCluster(), $cluster);
    }

    #[Test]
    public function role_page_classes_list_roles_extends_correct_parent(): void
    {
        $this->assertContains(ListRecords::class, class_parents(ListRoles::class));
    }

    #[Test]
    public function role_page_classes_create_role_extends_correct_parent(): void
    {
        $this->assertContains(CreateRecord::class, class_parents(CreateRole::class));
    }

    #[Test]
    public function role_page_classes_edit_role_extends_correct_parent(): void
    {
        $this->assertContains(EditRecord::class, class_parents(EditRole::class));
    }

    #[Test]
    public function role_page_classes_view_role_extends_correct_parent(): void
    {
        $this->assertContains(ViewRecord::class, class_parents(ViewRole::class));
    }

    #[Test]
    public function role_crud_operations_can_create_a_role(): void
    {
        $role = Role::create([
            'name' => 'test_role',
            'guard_name' => 'web',
        ]);

        $this->assertInstanceOf(Role::class, $role);
        $this->assertSame('test_role', $role->name);
        $this->assertSame('web', $role->guard_name);
    }

    #[Test]
    public function role_crud_operations_can_update_a_role(): void
    {
        $role = Role::create([
            'name' => 'old_name',
            'guard_name' => 'web',
        ]);

        $role->update(['name' => 'new_name']);

        $this->assertSame('new_name', $role->fresh()->name);
    }

    #[Test]
    public function role_crud_operations_can_delete_a_role(): void
    {
        $role = Role::create([
            'name' => 'deletable_role',
            'guard_name' => 'web',
        ]);
        $roleId = $role->id;

        $role->delete();

        $this->assertNull(Role::find($roleId));
    }

    #[Test]
    public function role_crud_operations_can_assign_permissions_to_a_role(): void
    {
        $permission1 = Permission::create(['name' => 'view_users', 'guard_name' => 'web']);
        $permission2 = Permission::create(['name' => 'edit_users', 'guard_name' => 'web']);

        $role = Role::create([
            'name' => 'user_manager',
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo([$permission1, $permission2]);

        $this->assertCount(2, $role->permissions);
        $this->assertTrue($role->hasPermissionTo('view_users'));
        $this->assertTrue($role->hasPermissionTo('edit_users'));
    }

    #[Test]
    public function role_crud_operations_can_sync_permissions_on_a_role(): void
    {
        $permission1 = Permission::create(['name' => 'perm_a', 'guard_name' => 'web']);
        $permission2 = Permission::create(['name' => 'perm_b', 'guard_name' => 'web']);
        $permission3 = Permission::create(['name' => 'perm_c', 'guard_name' => 'web']);

        $role = Role::create([
            'name' => 'synced_role',
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo([$permission1, $permission2]);
        $this->assertCount(2, $role->permissions);

        $role->syncPermissions([$permission2, $permission3]);
        $role->refresh();

        $this->assertCount(2, $role->permissions);
        $this->assertFalse($role->hasPermissionTo('perm_a'));
        $this->assertTrue($role->hasPermissionTo('perm_b'));
        $this->assertTrue($role->hasPermissionTo('perm_c'));
    }

    #[Test]
    public function role_crud_operations_can_revoke_permission_from_a_role(): void
    {
        $permission = Permission::create(['name' => 'revokable', 'guard_name' => 'web']);

        $role = Role::create([
            'name' => 'revoke_test_role',
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo($permission);
        $this->assertTrue($role->hasPermissionTo('revokable'));

        $role->revokePermissionTo($permission);
        $this->assertFalse($role->hasPermissionTo('revokable'));
    }
}

<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Feature\Commands;

use CapitalSafi\Shield\Commands\SuperAdminCommand;
use CapitalSafi\Shield\FilamentShieldPlugin;
use CapitalSafi\Shield\Support\Utils;
use CapitalSafi\Shield\Tests\Fixtures\Models\Team;
use CapitalSafi\Shield\Tests\TestCase;
use Filament\Panel;
use Filament\PanelRegistry;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class SuperAdminCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $panel = Panel::make()
            ->id('admin')
            ->default()
            ->path('admin')
            ->login()
            ->plugins([FilamentShieldPlugin::make()->centralApp()]);

        app(PanelRegistry::class)->register($panel);

        Route::name('filament.admin.auth.')
            ->prefix($panel->getPath())
            ->group(fn () => Route::get($panel->getLoginRouteSlug(), $panel->getLoginRouteAction())->name('login'));
    }

    protected function tearDown(): void
    {
        SuperAdminCommand::createSuperAdminUsing(null);

        parent::tearDown();
    }

    #[Test]
    public function existing_users_assigns_super_admin_role_to_user_specified_via_user_option(): void
    {
        $user = $this->superAdminUserModel()::factory()->create();
        $this->assertFalse($user->hasRole(Utils::getSuperAdminName()));

        $this->artisan('shield:super-admin', [
            '--user' => $user->id,
            '--panel' => 'admin',
        ])->assertSuccessful();

        $user->refresh();
        $this->assertTrue($user->hasRole(Utils::getSuperAdminName()));
    }

    #[Test]
    public function existing_users_auto_selects_the_only_existing_user(): void
    {
        $user = $this->superAdminUserModel()::factory()->create();

        $this->artisan('shield:super-admin', [
            '--panel' => 'admin',
        ])->assertSuccessful();

        $user->refresh();
        $this->assertTrue($user->hasRole(Utils::getSuperAdminName()));
    }

    #[Test]
    public function existing_users_prompts_for_user_selection_when_multiple_users_exist(): void
    {
        $this->superAdminUserModel()::factory()->create();
        $user2 = $this->superAdminUserModel()::factory()->create();

        $this->artisan('shield:super-admin', [
            '--panel' => 'admin',
        ])
            ->expectsQuestion('Please provide the `UserID` to be set as `super_admin`', (string) $user2->id)
            ->assertSuccessful();

        $user2->refresh();
        $this->assertTrue($user2->hasRole(Utils::getSuperAdminName()));
    }

    #[Test]
    public function interactive_creates_a_new_user_interactively_when_no_users_exist(): void
    {
        $this->artisan('shield:super-admin', [
            '--panel' => 'admin',
        ])
            ->expectsQuestion('Name', 'Test Admin')
            ->expectsQuestion('Email address', 'admin@example.com')
            ->expectsQuestion('Password', 'password123')
            ->assertSuccessful();

        $user = $this->superAdminUserModel()::where('email', 'admin@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Test Admin', $user->name);
        $this->assertTrue($user->hasRole(Utils::getSuperAdminName()));
    }

    #[Test]
    public function custom_creation_uses_custom_closure_when_registered(): void
    {
        SuperAdminCommand::createSuperAdminUsing(fn () => $this->superAdminUserModel()::create([
            'name' => 'Custom Admin',
            'email' => 'custom@example.com',
            'password' => Hash::make('secret'),
        ]));

        $this->artisan('shield:super-admin', [
            '--panel' => 'admin',
        ])->assertSuccessful();

        $user = $this->superAdminUserModel()::where('email', 'custom@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Custom Admin', $user->name);
        $this->assertTrue($user->hasRole(Utils::getSuperAdminName()));
    }

    #[Test]
    public function custom_creation_falls_back_to_interactive_prompts_when_the_closure_returns_null(): void
    {
        SuperAdminCommand::createSuperAdminUsing(fn () => null);

        $this->artisan('shield:super-admin', [
            '--panel' => 'admin',
        ])
            ->expectsQuestion('Name', 'Fallback Admin')
            ->expectsQuestion('Email address', 'fallback@example.com')
            ->expectsQuestion('Password', 'password123')
            ->assertSuccessful();

        $user = $this->superAdminUserModel()::where('email', 'fallback@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole(Utils::getSuperAdminName()));
    }

    #[Test]
    public function command_syncs_all_permissions_to_the_super_admin_role(): void
    {
        Permission::create(['name' => 'view_users', 'guard_name' => 'web']);
        Permission::create(['name' => 'edit_users', 'guard_name' => 'web']);
        Permission::create(['name' => 'delete_users', 'guard_name' => 'web']);

        $user = $this->superAdminUserModel()::factory()->create();

        $this->artisan('shield:super-admin', [
            '--user' => $user->id,
            '--panel' => 'admin',
        ])->assertSuccessful();

        $role = $user->roles()->where('name', Utils::getSuperAdminName())->first();
        $this->assertNotNull($role);
        $this->assertSame(
            ['delete_users', 'edit_users', 'view_users'],
            $role->permissions->pluck('name')->sort()->values()->toArray(),
        );
    }

    #[Test]
    public function command_displays_success_message_with_user_email(): void
    {
        $user = $this->superAdminUserModel()::factory()->create(['email' => 'success@example.com']);

        $this->artisan('shield:super-admin', [
            '--user' => $user->id,
            '--panel' => 'admin',
        ])
            ->expectsOutputToContain('success@example.com')
            ->assertSuccessful();
    }

    #[Test]
    public function command_fails_when_tenancy_is_enabled_without_tenant_option(): void
    {
        config()->set('permission.teams', true);
        app()[PermissionRegistrar::class]->teams = true;

        $user = $this->superAdminUserModel()::factory()->create();

        $this->artisan('shield:super-admin', [
            '--user' => $user->id,
            '--panel' => 'admin',
        ])->assertFailed();
    }

    #[Test]
    public function command_fails_before_creating_a_user_when_tenancy_is_enabled_without_tenant(): void
    {
        config()->set('permission.teams', true);
        app()[PermissionRegistrar::class]->teams = true;

        $this->artisan('shield:super-admin', ['--panel' => 'admin'])
            ->assertFailed();

        $this->assertSame(0, $this->superAdminUserModel()::count());
    }

    #[Test]
    public function command_fails_when_the_provided_tenant_does_not_exist(): void
    {
        $this->prepareTeamColumns();

        config()->set('permission.teams', true);
        config()->set('filament-shield.tenant_model', Team::class);
        app()[PermissionRegistrar::class]->teams = true;

        $user = $this->superAdminUserModel()::factory()->create();

        $this->artisan('shield:super-admin', [
            '--user' => $user->id,
            '--panel' => 'admin',
            '--tenant' => 999,
        ])->assertFailed();

        $user->refresh()->unsetRelation('roles');
        $this->assertEmpty($user->roles);
    }

    #[Test]
    public function command_skips_tenant_existence_validation_when_no_tenant_model_is_configured(): void
    {
        $this->prepareTeamColumns();

        config()->set('permission.teams', true);
        config()->set('filament-shield.tenant_model', null);
        $registrar = app()[PermissionRegistrar::class];
        $registrar->teams = true;
        $registrar->forgetCachedPermissions();

        $user = $this->superAdminUserModel()::factory()->create();

        $this->artisan('shield:super-admin', [
            '--user' => $user->id,
            '--panel' => 'admin',
            '--tenant' => 999,
        ])->assertSuccessful();

        setPermissionsTeamId(999);
        $user->refresh()->unsetRelation('roles');
        $this->assertTrue($user->hasRole(Utils::getSuperAdminName()));
    }

    #[Test]
    public function command_assigns_super_admin_role_with_tenant_when_tenant_is_provided(): void
    {
        $this->prepareTeamColumns();

        config()->set('permission.teams', true);
        config()->set('filament-shield.tenant_model', Team::class);
        $registrar = app()[PermissionRegistrar::class];
        $registrar->teams = true;
        $registrar->forgetCachedPermissions();

        $team = Team::factory()->create();
        $user = $this->superAdminUserModel()::factory()->create();

        $this->artisan('shield:super-admin', [
            '--user' => $user->id,
            '--panel' => 'admin',
            '--tenant' => $team->id,
        ])->assertSuccessful();

        $user->refresh()->unsetRelation('roles');
        $this->assertTrue($user->hasRole(Utils::getSuperAdminName()));
    }

    #[Test]
    public function command_fails_when_command_is_prohibited(): void
    {
        SuperAdminCommand::prohibit();

        try {
            $this->artisan('shield:super-admin', [
                '--panel' => 'admin',
            ])->assertFailed();
        } finally {
            SuperAdminCommand::prohibit(false);
        }
    }

    #[Test]
    public function command_prompts_for_panel_selection_when_panel_is_not_provided(): void
    {
        $user = $this->superAdminUserModel()::factory()->create();

        $this->artisan('shield:super-admin', [
            '--user' => $user->id,
        ])
            ->expectsQuestion('Which Panel would you like to use?', 'admin')
            ->assertSuccessful();

        $user->refresh();
        $this->assertTrue($user->hasRole(Utils::getSuperAdminName()));
    }

    private function prepareTeamColumns(): void
    {
        $teamFk = config('permission.column_names.team_foreign_key');

        Schema::table('roles', function (Blueprint $table) use ($teamFk): void {
            if (! Schema::hasColumn('roles', $teamFk)) {
                $table->unsignedBigInteger($teamFk)->nullable()->after('id');
            }
        });
        Schema::table('model_has_roles', function (Blueprint $table) use ($teamFk): void {
            if (! Schema::hasColumn('model_has_roles', $teamFk)) {
                $table->unsignedBigInteger($teamFk)->default(1);
            }
        });
        Schema::table('model_has_permissions', function (Blueprint $table) use ($teamFk): void {
            if (! Schema::hasColumn('model_has_permissions', $teamFk)) {
                $table->unsignedBigInteger($teamFk)->default(1);
            }
        });
    }

    private function superAdminUserModel(): string
    {
        return Utils::getAuthProviderFQCN();
    }
}

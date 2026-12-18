<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Plugin;

use CapitalSafi\Shield\FilamentShieldPlugin;
use CapitalSafi\Shield\Resources\Roles\RoleResource;
use CapitalSafi\Shield\Support\Utils;
use CapitalSafi\Shield\Tests\Fixtures\Models\User;
use CapitalSafi\Shield\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use Spatie\Permission\Models\Role;

class PluginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Mock Filament to avoid NoDefaultPanelSetException for tests that don't need it
        $this->app->bind('filament', function () {
            return new class
            {
                public function getResources()
                {
                    return [];
                }
            };
        });
    }

    #[Test]
    public function plugin_instantiation_can_be_instantiated(): void
    {
        $plugin = FilamentShieldPlugin::make();

        $this->assertInstanceOf(FilamentShieldPlugin::class, $plugin);
    }

    #[Test]
    public function plugin_instantiation_can_be_configured_as_central_app(): void
    {
        $plugin = FilamentShieldPlugin::make()->centralApp();

        $this->assertTrue($plugin->isCentralApp());
    }

    #[Test]
    public function plugin_instantiation_default_is_not_central_app(): void
    {
        $plugin = FilamentShieldPlugin::make();

        $this->assertFalse($plugin->isCentralApp());
    }

    #[Test]
    public function plugin_instantiation_has_correct_plugin_id(): void
    {
        $plugin = FilamentShieldPlugin::make();

        $this->assertSame('filament-shield', $plugin->getId());
    }

    #[Test]
    public function plugin_configuration_returns_correct_auth_provider_model(): void
    {
        $this->assertSame(User::class, Utils::getAuthProviderFQCN());
    }

    #[Test]
    public function plugin_configuration_detects_tenancy_is_disabled_when_no_tenant_panel_is_set(): void
    {
        $this->assertFalse(Utils::isTenancyEnabled());
    }

    #[Test]
    public function plugin_configuration_has_configurable_super_admin_role(): void
    {
        config()->set('filament-shield.super_admin.name', 'super-admin');

        $this->assertSame('super-admin', Utils::getSuperAdminName());
    }

    #[Test]
    public function plugin_configuration_has_configurable_panel_user_role(): void
    {
        config()->set('filament-shield.panel_user.name', 'panel-user');

        $this->assertSame('panel-user', Utils::getPanelUserRoleName());
    }

    #[Test]
    public function plugin_configuration_has_super_admin_enabled_by_default(): void
    {
        $this->assertTrue(Utils::isSuperAdminEnabled());
    }

    #[Test]
    public function plugin_configuration_has_panel_user_role_enabled_by_default(): void
    {
        $this->assertTrue(Utils::isPanelUserRoleEnabled());
    }

    #[Test]
    public function role_resource_configuration_has_correct_model(): void
    {
        $this->assertSame(Role::class, RoleResource::getModel());
    }

    #[Test]
    public function role_resource_configuration_has_record_title_attribute(): void
    {
        $reflection = new ReflectionClass(RoleResource::class);
        $property = $reflection->getProperty('recordTitleAttribute');

        $this->assertSame('name', $property->getDefaultValue());
    }

    #[Test]
    public function role_resource_configuration_can_get_slug_from_config(): void
    {
        $this->assertIsString(Utils::getResourceSlug());
    }

    #[Test]
    public function role_resource_configuration_can_get_cluster_from_config(): void
    {
        // Cluster can be null or a class name
        $cluster = Utils::getResourceCluster();
        $this->assertTrue($cluster === null || is_string($cluster));
    }
}

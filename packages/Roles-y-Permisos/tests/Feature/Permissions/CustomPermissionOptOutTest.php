<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Feature\Permissions;

use CapitalSafi\Shield\FilamentShield;
use CapitalSafi\Shield\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class CustomPermissionOptOutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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

    // ──────────────────────────────────────────────────────────
    // format_custom_permission_keys = false (opt-out)
    // ──────────────────────────────────────────────────────────

    #[Test]
    public function preserves_custom_permission_keys_as_is_when_formatting_is_disabled(): void
    {
        config([
            'filament-shield.permissions.case' => 'pascal',
            'filament-shield.permissions.separator' => ':',
            'filament-shield.permissions.format_custom_permission_keys' => false,
            'filament-shield.custom_permissions' => [
                'terraform.view_system_logs' => 'View System Logs',
                'keycloak:manage-users' => 'Manage Users',
                'custom_permission_key' => 'Custom Permission',
            ],
        ]);

        $shield = new FilamentShield;
        $result = $shield->transformCustomPermissions();

        // Keys must be exactly as defined — no case conversion
        $this->assertArrayHasKey('terraform.view_system_logs', $result);
        $this->assertArrayHasKey('keycloak:manage-users', $result);
        $this->assertArrayHasKey('custom_permission_key', $result);
    }

    #[Test]
    public function preserves_numeric_keyed_permission_keys_as_is_when_formatting_is_disabled(): void
    {
        config([
            'filament-shield.permissions.case' => 'pascal',
            'filament-shield.permissions.separator' => ':',
            'filament-shield.permissions.format_custom_permission_keys' => false,
            'filament-shield.custom_permissions' => [
                'view_system_logs',
                'manage-users',
            ],
        ]);

        $shield = new FilamentShield;
        $result = $shield->transformCustomPermissions();

        $this->assertArrayHasKey('view_system_logs', $result);
        $this->assertArrayHasKey('manage-users', $result);
    }

    #[Test]
    public function formats_custom_permission_keys_when_formatting_is_enabled_by_default(): void
    {
        config([
            'filament-shield.permissions.case' => 'pascal',
            'filament-shield.permissions.separator' => ':',
            'filament-shield.permissions.format_custom_permission_keys' => true,
            'filament-shield.custom_permissions' => [
                'view_system_logs' => 'View System Logs',
                'manage-users' => 'Manage Users',
            ],
        ]);

        $shield = new FilamentShield;
        $result = $shield->transformCustomPermissions();

        $this->assertArrayHasKey('ViewSystemLogs', $result);
        $this->assertArrayHasKey('ManageUsers', $result);
    }

    #[Test]
    public function defaults_to_formatting_when_format_custom_permission_keys_is_not_set(): void
    {
        config([
            'filament-shield.permissions.case' => 'pascal',
            'filament-shield.permissions.separator' => ':',
            'filament-shield.custom_permissions' => [
                'view_system_logs' => 'View System Logs',
            ],
        ]);

        // Explicitly remove the key to test the default
        config(['filament-shield.permissions.format_custom_permission_keys' => null]);

        $shield = new FilamentShield;
        $result = $shield->transformCustomPermissions();

        $this->assertArrayHasKey('ViewSystemLogs', $result);
    }

    // ──────────────────────────────────────────────────────────
    // buildPermissionKeyUsing closure with custom permissions
    // ──────────────────────────────────────────────────────────

    #[Test]
    public function routes_custom_permissions_through_build_permission_key_using_closure(): void
    {
        config([
            'filament-shield.permissions.case' => 'pascal',
            'filament-shield.permissions.separator' => ':',
            'filament-shield.custom_permissions' => [
                'manage_users' => 'Manage Users',
            ],
        ]);

        $shield = new FilamentShield;

        $capturedParams = [];
        $shield->buildPermissionKeyUsing(function ($entity, $affix, $subject, $case, $separator) use (&$capturedParams) {
            $capturedParams = compact('entity', 'affix', 'subject', 'case', 'separator');

            return 'custom_closure_result';
        });

        $result = $shield->transformCustomPermissions();

        $this->assertSame('custom', $capturedParams['entity']);
        $this->assertNull($capturedParams['affix']);
        $this->assertSame('manage_users', $capturedParams['subject']);
        $this->assertSame('pascal', $capturedParams['case']);
        $this->assertSame(':', $capturedParams['separator']);
        $this->assertArrayHasKey('custom_closure_result', $result);
    }

    #[Test]
    public function falls_back_to_default_formatting_when_closure_returns_null_for_custom_permissions(): void
    {
        config([
            'filament-shield.permissions.case' => 'pascal',
            'filament-shield.permissions.separator' => ':',
            'filament-shield.custom_permissions' => [
                'manage_users' => 'Manage Users',
            ],
        ]);

        $shield = new FilamentShield;

        $shield->buildPermissionKeyUsing(function ($entity, $affix, $subject, $case, $separator) {
            if ($entity === 'custom') {
                return null; // let default handle it
            }

            return "overridden_{$affix}_{$subject}";
        });

        $result = $shield->transformCustomPermissions();

        // Should fall back to default format (pascal)
        $this->assertArrayHasKey('ManageUsers', $result);
    }

    #[Test]
    public function allows_closure_to_return_raw_key_for_custom_while_transforming_resources(): void
    {
        config([
            'filament-shield.permissions.case' => 'pascal',
            'filament-shield.permissions.separator' => ':',
            'filament-shield.custom_permissions' => [
                'keycloak:manage-users' => 'Manage Users',
            ],
        ]);

        $shield = new FilamentShield;

        $shield->buildPermissionKeyUsing(function ($entity, $affix, $subject, $case, $separator) {
            if ($entity === 'custom') {
                return $subject; // use as-is for custom
            }

            return null; // default for everything else
        });

        $result = $shield->transformCustomPermissions();

        $this->assertArrayHasKey('keycloak:manage-users', $result);
    }

    #[Test]
    public function closure_takes_priority_over_format_custom_permission_keys_config(): void
    {
        config([
            'filament-shield.permissions.case' => 'pascal',
            'filament-shield.permissions.separator' => ':',
            'filament-shield.permissions.format_custom_permission_keys' => false,
            'filament-shield.custom_permissions' => [
                'manage_users' => 'Manage Users',
            ],
        ]);

        $shield = new FilamentShield;

        $shield->buildPermissionKeyUsing(function ($entity, $affix, $subject, $case, $separator) {
            if ($entity === 'custom') {
                return 'closure_wins';
            }

            return null;
        });

        $result = $shield->transformCustomPermissions();

        // Closure return takes priority even when formatting is disabled
        $this->assertArrayHasKey('closure_wins', $result);
    }

    #[Test]
    public function respects_format_custom_permission_keys_when_closure_returns_null(): void
    {
        config([
            'filament-shield.permissions.case' => 'pascal',
            'filament-shield.permissions.separator' => ':',
            'filament-shield.permissions.format_custom_permission_keys' => false,
            'filament-shield.custom_permissions' => [
                'manage_users' => 'Manage Users',
            ],
        ]);

        $shield = new FilamentShield;

        $shield->buildPermissionKeyUsing(function ($entity, $affix, $subject, $case, $separator) {
            return null; // fall back for everything
        });

        $result = $shield->transformCustomPermissions();

        // Closure returned null, formatting is disabled → raw key
        $this->assertArrayHasKey('manage_users', $result);
    }
}

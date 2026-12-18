<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Feature\Permissions;

use CapitalSafi\Shield\FilamentShield;
use CapitalSafi\Shield\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class CustomPermissionTest extends TestCase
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

    #[Test]
    public function returns_empty_array_when_custom_permissions_config_is_empty(): void
    {
        $shield = new FilamentShield;

        config(['filament-shield.custom_permissions' => []]);

        $result = $shield->transformCustomPermissions();

        $this->assertSame([], $result);
    }

    #[Test]
    public function returns_empty_array_when_custom_permissions_config_is_not_set(): void
    {
        $shield = new FilamentShield;

        config(['filament-shield.custom_permissions' => null]);

        $result = $shield->transformCustomPermissions();

        $this->assertSame([], $result);
    }

    #[Test]
    public function transforms_custom_permissions_with_string_keys_correctly(): void
    {
        $shield = new FilamentShield;

        config([
            'filament-shield.custom_permissions' => [
                'manage_users' => 'Manage Users',
                'view_reports' => 'View Reports',
                'export_data' => 'Export Data',
            ],
        ]);

        $result = $shield->transformCustomPermissions();

        $this->assertIsArray($result);
        $this->assertCount(3, $result);

        $this->assertArrayHasKey('ManageUsers', $result);
        $this->assertArrayHasKey('ViewReports', $result);
        $this->assertArrayHasKey('ExportData', $result);

        $this->assertSame('Manage Users', $result['ManageUsers']);
        $this->assertSame('View Reports', $result['ViewReports']);
        $this->assertSame('Export Data', $result['ExportData']);
    }

    #[Test]
    public function transforms_custom_permissions_with_numeric_keys_correctly(): void
    {
        $shield = new FilamentShield;

        config([
            'filament-shield.custom_permissions' => [
                0 => 'manage_users',
                1 => 'view_reports',
                2 => 'export_data',
            ],
        ]);

        $result = $shield->transformCustomPermissions();

        $this->assertIsArray($result);
        $this->assertCount(3, $result);

        $this->assertArrayHasKey('ManageUsers', $result);
        $this->assertArrayHasKey('ViewReports', $result);
        $this->assertArrayHasKey('ExportData', $result);

        $this->assertSame('Manage Users', $result['ManageUsers']);
        $this->assertSame('View Reports', $result['ViewReports']);
        $this->assertSame('Export Data', $result['ExportData']);
    }

    #[Test]
    public function uses_localized_labels_when_localized_or_formatted_is_true(): void
    {
        $shield = new FilamentShield;

        config([
            'filament-shield.custom_permissions' => [
                'manage_users' => 'Manage Users',
                'view_reports' => 'View Reports',
            ],
        ]);

        $result = $shield->transformCustomPermissions(true);

        $this->assertIsArray($result);
        $this->assertCount(2, $result);

        $this->assertSame('Manage Users', $result['ManageUsers']);
        $this->assertSame('View Reports', $result['ViewReports']);
    }

    #[Test]
    public function respects_different_permission_case_formats(): void
    {
        $this->assertSingleManageUsersPermissionForCase('kebab');
    }

    #[Test]
    public function handles_snake_case_permission_format(): void
    {
        $this->assertSingleManageUsersPermissionForCase('snake');
    }

    #[Test]
    public function handles_upper_snake_permission_format(): void
    {
        $this->assertSingleManageUsersPermissionForCase('upper_snake');
    }

    #[Test]
    public function handles_camel_case_permission_format(): void
    {
        $this->assertSingleManageUsersPermissionForCase('camel');
    }

    #[Test]
    public function handles_mixed_key_types_in_custom_permissions(): void
    {
        $shield = new FilamentShield;

        config([
            'filament-shield.custom_permissions' => [
                'manage_users' => 'Manage Users',
                0 => 'view_reports',
                'export_data' => 'Export Data',
                1 => 'delete_records',
            ],
        ]);

        $result = $shield->transformCustomPermissions();

        $this->assertIsArray($result);
        $this->assertCount(4, $result);

        $this->assertArrayHasKey('ManageUsers', $result);
        $this->assertArrayHasKey('ExportData', $result);

        $this->assertArrayHasKey('ViewReports', $result);
        $this->assertArrayHasKey('DeleteRecords', $result);
    }

    #[Test]
    public function handles_empty_labels_gracefully(): void
    {
        $shield = new FilamentShield;

        config([
            'filament-shield.custom_permissions' => [
                'test_permission' => '',
                0 => '',
            ],
        ]);

        $result = $shield->transformCustomPermissions();

        $this->assertIsArray($result);
        $this->assertCount(2, $result);

        $this->assertArrayHasKey('TestPermission', $result);
        $this->assertSame('', $result['TestPermission']);
    }

    #[Test]
    public function handles_special_characters_in_permission_names(): void
    {
        $shield = new FilamentShield;

        config([
            'filament-shield.custom_permissions' => [
                'manage-users-2' => 'Manage Users 2',
                'view_reports_2024' => 'View Reports 2024',
                'export-data-v2' => 'Export Data v2',
            ],
        ]);

        $result = $shield->transformCustomPermissions();

        $this->assertIsArray($result);
        $this->assertCount(3, $result);

        $this->assertArrayHasKey('ManageUsers2', $result);
        $this->assertArrayHasKey('ViewReports2024', $result);
        $this->assertArrayHasKey('ExportDataV2', $result);
    }

    private function assertSingleManageUsersPermissionForCase(string $case): void
    {
        config([
            'filament-shield.custom_permissions' => [
                'manage_users' => 'Manage Users',
            ],
            'filament-shield.permissions.case' => $case,
        ]);

        $shield = new FilamentShield;
        $result = $shield->transformCustomPermissions();

        $this->assertIsArray($result);
        $this->assertCount(1, $result);

        $keys = array_keys($result);
        $firstKey = $keys[0];
        $this->assertIsString($firstKey);
        $this->assertSame('Manage Users', $result[$firstKey]);
    }
}

<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Feature\Permissions;

use CapitalSafi\Shield\FilamentShield;
use CapitalSafi\Shield\Resources\Roles\RoleResource;
use CapitalSafi\Shield\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class FormatFaultToleranceTest extends TestCase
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
    // format() normalization: any input format → correct output
    // ──────────────────────────────────────────────────────────

    #[Test]
    public function converts_snake_case_input_to_kebab_case(): void
    {
        $this->assertCustomPermissionKey('kebab', ':', 'view_single_record', 'View Single Record', 'view-single-record');
    }

    #[Test]
    public function converts_upper_snake_input_to_kebab_case(): void
    {
        $this->assertCustomPermissionKey('kebab', ':', 'VIEW_SINGLE_RECORD', 'View Single Record', 'view-single-record');
    }

    #[Test]
    public function converts_kebab_case_input_to_snake_case(): void
    {
        $this->assertCustomPermissionKey('snake', ':', 'view-single-record', 'View Single Record', 'view_single_record');
    }

    #[Test]
    public function converts_camel_case_input_to_snake_case(): void
    {
        $this->assertCustomPermissionKey('snake', ':', 'viewSingleRecord', 'View Single Record', 'view_single_record');
    }

    #[Test]
    public function converts_snake_case_input_to_pascal_case(): void
    {
        $this->assertCustomPermissionKey('pascal', ':', 'view_system_logs', 'View System Logs', 'ViewSystemLogs');
    }

    #[Test]
    public function converts_snake_case_input_to_upper_snake_case(): void
    {
        $this->assertCustomPermissionKey('upper_snake', ':', 'force_delete_any', 'Force Delete Any', 'FORCE_DELETE_ANY');
    }

    #[Test]
    public function converts_pascal_case_input_to_kebab_case(): void
    {
        $this->assertCustomPermissionKey('kebab', ':', 'ForceDeleteAny', 'Force Delete Any', 'force-delete-any');
    }

    #[Test]
    public function normalizes_consistently_regardless_of_input_format(): void
    {
        $inputs = [
            'view_single_record' => 'View Single Record',
            'view-single-record' => 'View Single Record',
            'viewSingleRecord' => 'View Single Record',
            'ViewSingleRecord' => 'View Single Record',
            'VIEW_SINGLE_RECORD' => 'View Single Record',
        ];

        $cases = ['snake', 'kebab', 'pascal', 'camel', 'upper_snake', 'lower_snake'];

        foreach ($cases as $case) {
            $results = [];

            foreach ($inputs as $input => $label) {
                config([
                    'filament-shield.permissions.case' => $case,
                    'filament-shield.permissions.separator' => ':',
                    'filament-shield.custom_permissions' => [$input => $label],
                ]);

                $shield = new FilamentShield;
                $result = $shield->transformCustomPermissions();
                $results[] = array_keys($result)[0];
            }

            // All inputs should produce the same key for each case format
            $this->assertCount(1, array_unique($results), "Case '{$case}' produced inconsistent results: ".implode(', ', $results));
        }
    }

    // ──────────────────────────────────────────────────────────
    // Separator-aware formatting for custom permissions
    // ──────────────────────────────────────────────────────────

    #[Test]
    public function formats_each_segment_independently_when_custom_permission_contains_separator(): void
    {
        $this->assertCustomPermissionKey('pascal', ':', 'view:system_log', 'View System Log', 'View:SystemLog');
    }

    #[Test]
    public function formats_separator_delimited_custom_permission_in_snake_case(): void
    {
        $this->assertCustomPermissionKey('snake', ':', 'View:SystemLog', 'View System Log', 'view:system_log');
    }

    #[Test]
    public function formats_separator_delimited_custom_permission_in_kebab_case(): void
    {
        $this->assertCustomPermissionKey('kebab', '.', 'force_delete_any.system_log', 'Force Delete Any System Log', 'force-delete-any.system-log');
    }

    // ──────────────────────────────────────────────────────────
    // Resource permission formatting also benefits from normalization
    // ──────────────────────────────────────────────────────────

    #[Test]
    public function normalizes_resource_affixes_regardless_of_input_format(): void
    {
        config([
            'filament-shield.permissions.case' => 'snake',
            'filament-shield.permissions.separator' => ':',
        ]);

        $shield = new FilamentShield;

        // Build permissions separately to avoid key deduplication in mapWithKeys
        $permissions1 = $shield->getDefaultPermissionKeys(RoleResource::class, ['force_delete_any']);
        $permissions2 = $shield->getDefaultPermissionKeys(RoleResource::class, ['forceDeleteAny']);

        // Both input formats should produce the same permission key
        $this->assertSame($permissions2['forceDeleteAny']['key'], $permissions1['forceDeleteAny']['key']);
    }

    private function assertCustomPermissionKey(string $case, string $separator, string $input, string $label, string $expectedKey): void
    {
        config([
            'filament-shield.permissions.case' => $case,
            'filament-shield.permissions.separator' => $separator,
            'filament-shield.custom_permissions' => [
                $input => $label,
            ],
        ]);

        $shield = new FilamentShield;
        $result = $shield->transformCustomPermissions();

        $this->assertArrayHasKey($expectedKey, $result);
    }
}

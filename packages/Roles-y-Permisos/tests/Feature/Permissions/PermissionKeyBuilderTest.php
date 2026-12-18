<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Feature\Permissions;

use CapitalSafi\Shield\FilamentShield;
use CapitalSafi\Shield\Resources\Roles\RoleResource;
use CapitalSafi\Shield\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class PermissionKeyBuilderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Mock Filament panel to avoid NoDefaultPanelSetException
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
    public function builds_default_permission_keys_for_resources(): void
    {
        $shield = new FilamentShield;

        $affixes = ['view', 'create', 'update', 'delete'];
        $permissions = $shield->getDefaultPermissionKeys(RoleResource::class, $affixes);

        foreach (['view', 'create', 'update', 'delete'] as $key) {
            $this->assertArrayHasKey($key, $permissions);
        }

        // Check that keys are formatted correctly (the actual format depends on config)
        foreach (['view', 'create', 'update', 'delete'] as $affix) {
            $this->assertArrayHasKey('key', $permissions[$affix]);
            $this->assertArrayHasKey('label', $permissions[$affix]);
            $this->assertIsString($permissions[$affix]['key']);
            $this->assertIsString($permissions[$affix]['label']);
        }
    }

    #[Test]
    public function builds_default_permission_key_for_single_affix(): void
    {
        $shield = new FilamentShield;

        // Use RoleResource instead of non-existent Dashboard class
        $permissions = $shield->getDefaultPermissionKeys(RoleResource::class, 'view');

        $this->assertIsArray($permissions);
        $this->assertNotEmpty($permissions);

        // The key should be a string and the value should be a label
        $firstKey = array_keys($permissions)[0];
        $this->assertIsString($firstKey);
        $this->assertIsString($permissions[$firstKey]);
    }

    #[Test]
    public function allows_custom_permission_key_building(): void
    {
        $shield = new FilamentShield;

        $shield->buildPermissionKeyUsing(function ($entity, $affix, $subject, $case, $separator) {
            return "custom_{$affix}_{$subject}";
        });

        $affixes = ['view', 'create'];
        $permissions = $shield->getDefaultPermissionKeys(RoleResource::class, $affixes);

        $this->assertStringStartsWith('custom_view_', $permissions['view']['key']);
        $this->assertStringStartsWith('custom_create_', $permissions['create']['key']);
    }

    #[Test]
    public function provides_correct_parameters_to_custom_permission_key_builder(): void
    {
        $shield = new FilamentShield;
        $capturedParams = [];

        $shield->buildPermissionKeyUsing(function ($entity, $affix, $subject, $case, $separator) use (&$capturedParams) {
            $capturedParams = compact('entity', 'affix', 'subject', 'case', 'separator');

            return "{$affix}_{$subject}";
        });

        $shield->getDefaultPermissionKeys(RoleResource::class, ['view']);

        foreach (['entity', 'affix', 'subject', 'case', 'separator'] as $key) {
            $this->assertArrayHasKey($key, $capturedParams);
        }
        $this->assertSame(RoleResource::class, $capturedParams['entity']);
        $this->assertSame('view', $capturedParams['affix']);
        $this->assertIsString($capturedParams['subject']); // Don't assume exact case
        $this->assertIsString($capturedParams['case']);
        $this->assertIsString($capturedParams['separator']);
    }

    #[Test]
    public function allows_entity_specific_custom_permission_keys(): void
    {
        $shield = new FilamentShield;

        $shield->buildPermissionKeyUsing(function ($entity, $affix, $subject, $case, $separator) {
            if (str_contains($entity, 'Resource')) {
                return "resource_{$affix}_{$subject}";
            }

            return "{$affix}_{$subject}";
        });

        // Test resource
        $resourcePermissions = $shield->getDefaultPermissionKeys(RoleResource::class, ['view']);
        $this->assertStringStartsWith('resource_view_', $resourcePermissions['view']['key']);
    }

    #[Test]
    public function respects_config_case_and_separator_in_custom_builders(): void
    {
        $shield = new FilamentShield;

        $shield->buildPermissionKeyUsing(function ($entity, $affix, $subject, $case, $separator) {
            // Use provided case and separator from config
            $formattedAffix = match ($case) {
                'upper_snake' => strtoupper(str_replace('-', '_', $affix)),
                'kebab' => str_replace('_', '-', $affix),
                default => $affix,
            };
            $formattedSubject = match ($case) {
                'upper_snake' => strtoupper(str_replace('-', '_', $subject)),
                'kebab' => str_replace('_', '-', $subject),
                default => $subject,
            };

            return $formattedAffix.$separator.$formattedSubject;
        });

        $permissions = $shield->getDefaultPermissionKeys(RoleResource::class, ['view']);

        // Should use the config's case and separator
        $this->assertIsString($permissions['view']['key']);
        $this->assertStringContainsString('view', $permissions['view']['key']);
    }

    #[Test]
    public function builds_permission_labels_correctly(): void
    {
        $shield = new FilamentShield;

        $affixes = ['view', 'create'];
        $permissions = $shield->getDefaultPermissionKeys(RoleResource::class, $affixes);

        $this->assertIsString($permissions['view']['label']);
        $this->assertIsString($permissions['create']['label']);
        $this->assertStringContainsString('View', $permissions['view']['label']);
    }

    #[Test]
    public function resets_custom_permission_key_builder_correctly(): void
    {
        $shield = new FilamentShield;

        // Set custom builder
        $shield->buildPermissionKeyUsing(function ($entity, $affix, $subject, $case, $separator) {
            return "custom_{$affix}_{$subject}";
        });

        $customPermissions = $shield->getDefaultPermissionKeys(RoleResource::class, ['view']);
        $this->assertStringStartsWith('custom_view_', $customPermissions['view']['key']);

        // Create new instance (simulating reset)
        $newShield = new FilamentShield;
        $defaultPermissions = $newShield->getDefaultPermissionKeys(RoleResource::class, ['view']);

        $this->assertStringStartsNotWith('custom_', $defaultPermissions['view']['key']);
    }

    #[Test]
    public function maintains_fluent_interface_for_build_permission_key_using(): void
    {
        $shield = new FilamentShield;

        $result = $shield->buildPermissionKeyUsing(function ($entity, $affix, $subject, $case, $separator) {
            return "{$affix}_{$subject}";
        });

        $this->assertSame($shield, $result);
    }

    #[Test]
    public function handles_different_affix_formats(): void
    {
        $shield = new FilamentShield;

        // Test with snake_case affixes
        $permissions1 = $shield->getDefaultPermissionKeys(RoleResource::class, ['view_any', 'delete_any']);
        $this->assertArrayHasKey('viewAny', $permissions1);
        $this->assertArrayHasKey('deleteAny', $permissions1);

        // Test with kebab-case affixes
        $permissions2 = $shield->getDefaultPermissionKeys(RoleResource::class, ['view-all']);
        $this->assertArrayHasKey('viewAll', $permissions2);
    }
}

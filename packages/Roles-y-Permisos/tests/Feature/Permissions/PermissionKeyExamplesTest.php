<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Feature\Permissions;

use CapitalSafi\Shield\FilamentShield;
use CapitalSafi\Shield\Resources\Roles\RoleResource;
use CapitalSafi\Shield\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Example usage tests for the buildPermissionKeyUsing functionality
 */
class PermissionKeyExamplesTest extends TestCase
{
    #[Test]
    public function example_creates_custom_permission_keys_with_prefixes(): void
    {
        $shield = new FilamentShield;

        // Example: Add a custom prefix to all permission keys
        $shield->buildPermissionKeyUsing(function ($entity, $affix, $subject, $case, $separator) {
            return "myapp_{$affix}_{$subject}";
        });

        $permissions = $shield->getDefaultPermissionKeys(RoleResource::class, ['view', 'create']);

        $this->assertStringStartsWith('myapp_view_', $permissions['view']['key']);
        $this->assertStringStartsWith('myapp_create_', $permissions['create']['key']);
    }

    #[Test]
    public function example_creates_different_formats_based_on_entity_type(): void
    {
        $shield = new FilamentShield;

        // Example: Different naming conventions for different entity types
        $shield->buildPermissionKeyUsing(function ($entity, $affix, $subject, $case, $separator) {
            if (str_contains($entity, 'Resource')) {
                return "admin.{$affix}.{$subject}"; // dot notation for resources
            }
            if (str_contains($entity, 'Page')) {
                return "page-{$affix}-{$subject}"; // kebab-case for pages
            }

            return "{$affix}_{$subject}"; // default underscore
        });

        $permissions = $shield->getDefaultPermissionKeys(RoleResource::class, ['view']);
        $this->assertStringStartsWith('admin.view.', $permissions['view']['key']);
    }

    #[Test]
    public function example_respects_existing_configuration(): void
    {
        $shield = new FilamentShield;

        // Example: Use the existing case and separator from config, but add custom logic
        $shield->buildPermissionKeyUsing(function ($entity, $affix, $subject, $case, $separator) {
            // Get the class name for more specific permissions
            $entityName = class_basename($entity);

            // Format using the provided case and separator from config
            $formattedAffix = match ($case) {
                'kebab' => str_replace('_', '-', $affix),
                'upper_snake' => strtoupper(str_replace('-', '_', $affix)),
                default => $affix,
            };

            $formattedSubject = match ($case) {
                'kebab' => str_replace('_', '-', strtolower($entityName)),
                'upper_snake' => strtoupper(str_replace('-', '_', $entityName)),
                default => strtolower($entityName),
            };

            return $formattedAffix.$separator.$formattedSubject;
        });

        $permissions = $shield->getDefaultPermissionKeys(RoleResource::class, ['view']);

        // Should use the entity class name instead of just the subject
        $this->assertStringContainsString('view', $permissions['view']['key']);
        $this->assertStringContainsString('roleresource', $permissions['view']['key']); // or similar format
    }
}

<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Feature\Permissions;

use CapitalSafi\Shield\FilamentShield;
use CapitalSafi\Shield\Resources\Roles\RoleResource;
use CapitalSafi\Shield\Tests\TestCase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;

class SeparatorCaseValidationTest extends TestCase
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
    // Separator / case conflict validation
    // ──────────────────────────────────────────────────────────

    #[Test]
    public function throws_exception_when_underscore_separator_is_used_with_snake_case(): void
    {
        config([
            'filament-shield.permissions.separator' => '_',
            'filament-shield.permissions.case' => 'snake',
        ]);

        $this->expectException(InvalidArgumentException::class);

        $shield = new FilamentShield;
        $shield->getDefaultPermissionKeys(RoleResource::class, ['view']);
    }

    #[Test]
    public function throws_exception_when_underscore_separator_is_used_with_lower_snake_case(): void
    {
        config([
            'filament-shield.permissions.separator' => '_',
            'filament-shield.permissions.case' => 'lower_snake',
        ]);

        $this->expectException(InvalidArgumentException::class);

        $shield = new FilamentShield;
        $shield->getDefaultPermissionKeys(RoleResource::class, ['view']);
    }

    #[Test]
    public function throws_exception_when_underscore_separator_is_used_with_upper_snake_case(): void
    {
        config([
            'filament-shield.permissions.separator' => '_',
            'filament-shield.permissions.case' => 'upper_snake',
        ]);

        $this->expectException(InvalidArgumentException::class);

        $shield = new FilamentShield;
        $shield->getDefaultPermissionKeys(RoleResource::class, ['view']);
    }

    #[Test]
    public function throws_exception_when_hyphen_separator_is_used_with_kebab_case(): void
    {
        config([
            'filament-shield.permissions.separator' => '-',
            'filament-shield.permissions.case' => 'kebab',
        ]);

        $this->expectException(InvalidArgumentException::class);

        $shield = new FilamentShield;
        $shield->getDefaultPermissionKeys(RoleResource::class, ['view']);
    }

    #[Test]
    public function allows_underscore_separator_with_pascal_case(): void
    {
        config([
            'filament-shield.permissions.separator' => '_',
            'filament-shield.permissions.case' => 'pascal',
        ]);

        $shield = new FilamentShield;
        $permissions = $shield->getDefaultPermissionKeys(RoleResource::class, ['view']);

        $this->assertArrayHasKey('view', $permissions);
        $this->assertIsString($permissions['view']['key']);
    }

    #[Test]
    public function allows_underscore_separator_with_camel_case(): void
    {
        config([
            'filament-shield.permissions.separator' => '_',
            'filament-shield.permissions.case' => 'camel',
        ]);

        $shield = new FilamentShield;
        $permissions = $shield->getDefaultPermissionKeys(RoleResource::class, ['view']);

        $this->assertArrayHasKey('view', $permissions);
        $this->assertIsString($permissions['view']['key']);
    }

    #[Test]
    public function allows_dot_separator_with_any_case(): void
    {
        $cases = ['snake', 'kebab', 'pascal', 'camel', 'upper_snake', 'lower_snake'];

        foreach ($cases as $case) {
            config([
                'filament-shield.permissions.separator' => '.',
                'filament-shield.permissions.case' => $case,
            ]);

            $shield = new FilamentShield;
            $permissions = $shield->getDefaultPermissionKeys(RoleResource::class, ['view']);

            $this->assertArrayHasKey('view', $permissions);
        }
    }

    #[Test]
    public function allows_colon_separator_with_any_case(): void
    {
        $cases = ['snake', 'kebab', 'pascal', 'camel', 'upper_snake', 'lower_snake'];

        foreach ($cases as $case) {
            config([
                'filament-shield.permissions.separator' => ':',
                'filament-shield.permissions.case' => $case,
            ]);

            $shield = new FilamentShield;
            $permissions = $shield->getDefaultPermissionKeys(RoleResource::class, ['view']);

            $this->assertArrayHasKey('view', $permissions);
        }
    }
}

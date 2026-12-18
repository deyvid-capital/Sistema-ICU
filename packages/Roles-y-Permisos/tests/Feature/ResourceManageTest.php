<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Feature;

use CapitalSafi\Shield\FilamentShield;
use CapitalSafi\Shield\Resources\Roles\RoleResource;
use CapitalSafi\Shield\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class ResourceManageTest extends TestCase
{
    private FilamentShield $shield;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shield = new class extends FilamentShield
        {
            public function policyMethodsFor(?string $resource = null): array
            {
                return $this->getDefaultPolicyMethodsOrFor($resource);
            }
        };
    }

    #[Test]
    public function manage_lookups_apply_the_managed_method_list_to_the_exact_resource_class(): void
    {
        config()->set('filament-shield.policies.merge', false);
        config()->set('filament-shield.resources.manage', [
            'App\Filament\Admin\Resources\UserResource' => ['viewAny', 'view'],
        ]);

        $this->assertSame(['viewAny', 'view'], $this->shield->policyMethodsFor('App\Filament\Admin\Resources\UserResource'));
    }

    #[Test]
    public function manage_lookups_keep_overrides_separate_for_resources_sharing_a_class_basename(): void
    {
        config()->set('filament-shield.policies.merge', false);
        config()->set('filament-shield.resources.manage', [
            'App\Filament\Admin\Resources\UserResource' => ['viewAny', 'view', 'update'],
            'App\Filament\Client\Resources\UserResource' => ['viewAny'],
        ]);

        $this->assertSame(['viewAny', 'view', 'update'], $this->shield->policyMethodsFor('App\Filament\Admin\Resources\UserResource'));
        $this->assertSame(['viewAny'], $this->shield->policyMethodsFor('App\Filament\Client\Resources\UserResource'));
    }

    #[Test]
    public function manage_lookups_match_manage_keys_verbatim_without_path_interpretation(): void
    {
        config()->set('filament-shield.policies.merge', false);
        config()->set('filament-shield.resources.manage', [
            'App/Filament/Admin/Resources/UserResource' => ['viewAny'],
            'App/Filament/Client/Resources/UserResource' => ['viewAny', 'view'],
        ]);

        $this->assertSame(['viewAny'], $this->shield->policyMethodsFor('App/Filament/Admin/Resources/UserResource'));
        $this->assertSame(['viewAny', 'view'], $this->shield->policyMethodsFor('App/Filament/Client/Resources/UserResource'));
    }

    #[Test]
    public function manage_lookups_fall_back_to_the_default_methods_for_unmanaged_resources(): void
    {
        config()->set('filament-shield.policies.merge', false);
        config()->set('filament-shield.resources.manage', [
            'App\Filament\Admin\Resources\UserResource' => ['viewAny'],
        ]);

        $this->assertSame(
            $this->shield->policyMethodsFor(),
            $this->shield->policyMethodsFor('App\Filament\Admin\Resources\PostResource'),
        );
    }

    #[Test]
    public function manage_lookups_merge_managed_methods_with_the_defaults_when_policies_merge_is_enabled(): void
    {
        config()->set('filament-shield.policies.merge', true);
        config()->set('filament-shield.resources.manage', [
            'App\Filament\Admin\Resources\UserResource' => ['publish'],
        ]);

        $methods = $this->shield->policyMethodsFor('App\Filament\Admin\Resources\UserResource');

        $this->assertContains('publish', $methods);
        $this->assertContains('viewAny', $methods);
    }

    #[Test]
    public function manage_lookups_resolve_the_shipped_role_resource_entry_from_the_default_config(): void
    {
        config()->set('filament-shield.policies.merge', false);

        $this->assertSame(
            ['viewAny', 'view', 'create', 'update', 'delete'],
            $this->shield->policyMethodsFor(RoleResource::class),
        );
    }
}

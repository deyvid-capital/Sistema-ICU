<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Feature\Commands;

use App\Domain\Users\Models\Account;
use CapitalSafi\Shield\Commands\Concerns\CanGeneratePolicy;
use CapitalSafi\Shield\Facades\FilamentShield;
use CapitalSafi\Shield\Support\Utils;
use CapitalSafi\Shield\Tests\Fixtures\LegacyUser;
use CapitalSafi\Shield\Tests\Fixtures\Models\Applications\Application;
use CapitalSafi\Shield\Tests\TestCase;
use Modules\Blog\Models\DataModels\Draft;
use Modules\Blog\Models\Item;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Websrc\Models\Customer;

require_once __DIR__.'/../../Fixtures/Modules/Blog/src/Models/Item.php';
require_once __DIR__.'/../../Fixtures/Modules/Blog/src/Models/DataModels/Draft.php';
require_once __DIR__.'/../../Fixtures/websrc/Models/Customer.php';
require_once __DIR__.'/../../Fixtures/Domain/Users/Models/Account.php';

class CanGeneratePolicyTest extends TestCase
{
    private object $policyGenerator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->declareAppModel('App\Models\Author');
        $this->declareAppModel('App\Models\Blog\Category');

        $this->policyGenerator = new class
        {
            use CanGeneratePolicy;

            public function callGeneratePolicyPath(array $entity): string
            {
                return $this->generatePolicyPath($entity);
            }

            public function callGeneratePolicyStubVariables(array $entity): array
            {
                return $this->generatePolicyStubVariables($entity);
            }
        };
    }

    #[Test]
    public function generate_policy_path_generates_correct_policy_path_for_a_flat_model_with_a_non_default_policy_path(): void
    {
        $policyPath = app_path('Filament'.DIRECTORY_SEPARATOR.'Policies');
        config()->set('filament-shield.policies.path', $policyPath);

        Utils::flushPsr4Cache();

        $result = $this->policyGenerator->callGeneratePolicyPath([
            'modelFqcn' => 'App\Models\Author',
            'model' => 'Author',
        ]);

        $this->assertSame($policyPath.DIRECTORY_SEPARATOR.'AuthorPolicy.php', $result);
    }

    #[Test]
    public function generate_policy_path_generates_correct_policy_path_for_a_nested_model_with_a_non_default_policy_path(): void
    {
        $policyPath = app_path('Filament'.DIRECTORY_SEPARATOR.'Policies');
        config()->set('filament-shield.policies.path', $policyPath);

        Utils::flushPsr4Cache();

        $result = $this->policyGenerator->callGeneratePolicyPath([
            'modelFqcn' => 'App\Models\Blog\Category',
            'model' => 'Category',
        ]);

        $this->assertSame(
            $policyPath.DIRECTORY_SEPARATOR.'Blog'.DIRECTORY_SEPARATOR.'CategoryPolicy.php',
            $result,
        );
    }

    #[Test]
    public function generate_policy_path_generates_correct_policy_path_for_a_flat_model_with_the_default_policy_path(): void
    {
        $policyPath = app_path('Policies');
        config()->set('filament-shield.policies.path', $policyPath);

        Utils::flushPsr4Cache();

        $result = $this->policyGenerator->callGeneratePolicyPath([
            'modelFqcn' => 'App\Models\Author',
            'model' => 'Author',
        ]);

        $this->assertSame($policyPath.DIRECTORY_SEPARATOR.'AuthorPolicy.php', $result);
    }

    #[Test]
    public function generate_policy_path_generates_correct_policy_path_for_a_nested_model_with_the_default_policy_path(): void
    {
        $policyPath = app_path('Policies');
        config()->set('filament-shield.policies.path', $policyPath);

        Utils::flushPsr4Cache();

        $result = $this->policyGenerator->callGeneratePolicyPath([
            'modelFqcn' => 'App\Models\Blog\Category',
            'model' => 'Category',
        ]);

        $this->assertSame(
            $policyPath.DIRECTORY_SEPARATOR.'Blog'.DIRECTORY_SEPARATOR.'CategoryPolicy.php',
            $result,
        );
    }

    #[Test]
    public function stub_variables_generates_correct_namespace_for_a_flat_model_with_a_non_default_policy_path(): void
    {
        $policyPath = app_path('Filament'.DIRECTORY_SEPARATOR.'Policies');
        config()->set('filament-shield.policies.path', $policyPath);

        Utils::flushPsr4Cache();

        $result = $this->policyStubVariablesFor('Author', 'App\Models\Author');

        $this->assertSame(Utils::resolveNamespaceFromPath($policyPath), $result['namespace']);
    }

    #[Test]
    public function stub_variables_generates_correct_namespace_for_a_nested_model_with_a_non_default_policy_path(): void
    {
        $policyPath = app_path('Filament'.DIRECTORY_SEPARATOR.'Policies');
        config()->set('filament-shield.policies.path', $policyPath);

        Utils::flushPsr4Cache();

        $result = $this->policyStubVariablesFor('Category', 'App\Models\Blog\Category');

        $this->assertSame(Utils::resolveNamespaceFromPath($policyPath).'\\Blog', $result['namespace']);
    }

    #[Test]
    public function policy_placement_centralizes_vendor_model_policies_into_the_configured_path(): void
    {
        $path = $this->policyGenerator->callGeneratePolicyPath([
            'modelFqcn' => Role::class,
            'model' => 'Role',
        ]);
        $variables = $this->policyStubVariablesFor('Role', Role::class);

        $this->assertSame(app_path('Policies').DIRECTORY_SEPARATOR.'RolePolicy.php', $path);
        $this->assertSame('App\Policies', $variables['namespace']);
    }

    #[Test]
    public function policy_placement_co_locates_module_src_model_policies_beside_their_models_with_a_discoverable_namespace(): void
    {
        $path = $this->policyGenerator->callGeneratePolicyPath([
            'modelFqcn' => Item::class,
            'model' => 'Item',
        ]);
        $variables = $this->policyStubVariablesFor('Item', Item::class);

        $this->assertStringEndsWith(implode(DIRECTORY_SEPARATOR, ['Fixtures', 'Modules', 'Blog', 'src', 'Policies', 'ItemPolicy.php']), $path);
        $this->assertSame('Modules\Blog\Policies', $variables['namespace']);
    }

    #[Test]
    public function policy_placement_replaces_the_models_directory_itself_never_deeper_directory_names_ending_in_models(): void
    {
        $path = $this->policyGenerator->callGeneratePolicyPath([
            'modelFqcn' => Draft::class,
            'model' => 'Draft',
        ]);
        $variables = $this->policyStubVariablesFor('Draft', Draft::class);

        $this->assertStringEndsWith(implode(DIRECTORY_SEPARATOR, ['Fixtures', 'Modules', 'Blog', 'src', 'Policies', 'DataModels', 'DraftPolicy.php']), $path);
        $this->assertSame('Modules\Blog\Policies\DataModels', $variables['namespace']);
    }

    #[Test]
    public function policy_placement_no_longer_treats_paths_merely_containing_the_src_substring_as_central(): void
    {
        $path = $this->policyGenerator->callGeneratePolicyPath([
            'modelFqcn' => Customer::class,
            'model' => 'Customer',
        ]);
        $variables = $this->policyStubVariablesFor('Customer', Customer::class);

        $this->assertStringEndsWith(implode(DIRECTORY_SEPARATOR, ['Fixtures', 'websrc', 'Policies', 'CustomerPolicy.php']), $path);
        $this->assertSame('Websrc\Policies', $variables['namespace']);
    }

    #[Test]
    public function policy_placement_keeps_domain_model_policies_beside_their_models(): void
    {
        $path = $this->policyGenerator->callGeneratePolicyPath([
            'modelFqcn' => Account::class,
            'model' => 'Account',
        ]);
        $variables = $this->policyStubVariablesFor('Account', Account::class);

        $this->assertStringEndsWith(implode(DIRECTORY_SEPARATOR, ['Fixtures', 'Domain', 'Users', 'Policies', 'AccountPolicy.php']), $path);
        $this->assertSame('App\Domain\Users\Policies', $variables['namespace']);
    }

    #[Test]
    public function policy_placement_co_locates_nested_models_of_a_non_app_models_tree_into_a_sibling_policies_tree(): void
    {
        $path = $this->policyGenerator->callGeneratePolicyPath([
            'modelFqcn' => Application::class,
            'model' => 'Application',
        ]);
        $variables = $this->policyStubVariablesFor('Application', Application::class);

        $this->assertStringEndsWith(implode(DIRECTORY_SEPARATOR, ['Fixtures', 'Policies', 'Applications', 'ApplicationPolicy.php']), $path);
        $this->assertSame('CapitalSafi\Shield\Tests\Fixtures\Policies\Applications', $variables['namespace']);
    }

    #[Test]
    public function policy_placement_falls_back_to_the_configured_path_with_a_valid_namespace_for_models_outside_any_models_directory(): void
    {
        $path = $this->policyGenerator->callGeneratePolicyPath([
            'modelFqcn' => LegacyUser::class,
            'model' => 'LegacyUser',
        ]);
        $variables = $this->policyStubVariablesFor('LegacyUser', LegacyUser::class);

        $this->assertSame(app_path('Policies').DIRECTORY_SEPARATOR.'LegacyUserPolicy.php', $path);
        $this->assertSame('App\Policies', $variables['namespace']);
    }

    private function policyStubVariablesFor(string $model, string $modelFqcn): array
    {
        FilamentShield::shouldReceive('getResourcePolicyActionsWithPermissions')
            ->once()
            ->andReturn([]);

        return $this->policyGenerator->callGeneratePolicyStubVariables([
            'modelFqcn' => $modelFqcn,
            'model' => $model,
            'resourceFqcn' => 'DummyResource',
        ]);
    }
}

<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Feature\Commands;

use CapitalSafi\Shield\Tests\Fixtures\GeneratorPanelProvider;
use CapitalSafi\Shield\Tests\Fixtures\PluginProvidedPolicy;
use CapitalSafi\Shield\Tests\TestCase;
use Filament\PanelRegistry;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Modules\Blog\Models\Item;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use Spatie\Permission\Models\Permission;

require_once __DIR__.'/../../Fixtures/Modules/Blog/src/Models/Item.php';

class GenerateCommandPolicyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->register(GeneratorPanelProvider::class);
        $this->app->forgetInstance(PanelRegistry::class);

        $this->declareAppModel('App\Models\Author');
        $this->declareAppModel('App\Models\Editor');
        $this->declareAppModel('App\Models\Reporter');
    }

    protected function tearDown(): void
    {
        File::delete([
            app_path('Policies'.DIRECTORY_SEPARATOR.'AuthorPolicy.php'),
            app_path('Policies'.DIRECTORY_SEPARATOR.'EditorPolicy.php'),
            app_path('Policies'.DIRECTORY_SEPARATOR.'ReporterPolicy.php'),
        ]);

        File::deleteDirectory($this->modulePoliciesPath());

        parent::tearDown();
    }

    #[Test]
    public function it_generates_app_model_policies_into_the_configured_path_with_the_configured_namespace(): void
    {
        $this->artisan('shield:generate', [
            '--panel' => 'generator',
            '--option' => 'policies',
            '--resource' => 'AuthorResource',
        ])->assertSuccessful();

        $policyPath = app_path('Policies'.DIRECTORY_SEPARATOR.'AuthorPolicy.php');

        $this->assertTrue(File::exists($policyPath));
        $this->assertStringContainsString('namespace App\Policies;', File::get($policyPath));
        $this->assertStringContainsString('use App\Models\Author;', File::get($policyPath));
        $this->assertStringContainsString('class AuthorPolicy', File::get($policyPath));
    }

    #[Test]
    public function it_generates_module_policies_beside_their_models_where_laravel_discovers_them(): void
    {
        $this->artisan('shield:generate', [
            '--panel' => 'generator',
            '--option' => 'policies',
            '--resource' => 'ItemResource',
        ])->assertSuccessful();

        $policyPath = $this->modulePoliciesPath().DIRECTORY_SEPARATOR.'ItemPolicy.php';

        $this->assertTrue(File::exists($policyPath));
        $this->assertStringContainsString('namespace Modules\Blog\Policies;', File::get($policyPath));
        $this->assertStringContainsString('class ItemPolicy', File::get($policyPath));
    }

    #[Test]
    public function it_skips_a_model_whose_policy_is_provided_elsewhere_but_still_generates_its_permissions(): void
    {
        Gate::policy('App\Models\Author', PluginProvidedPolicy::class);

        $this->artisan('shield:generate', [
            '--panel' => 'generator',
            '--option' => 'policies_and_permissions',
            '--resource' => 'AuthorResource',
        ])
            ->expectsOutputToContain(PluginProvidedPolicy::class)
            ->assertSuccessful();

        $this->assertFalse(File::exists(app_path('Policies'.DIRECTORY_SEPARATOR.'AuthorPolicy.php')));
        $this->assertTrue(Permission::where('name', 'ViewAny:Author')->exists());
    }

    #[Test]
    public function it_takes_over_a_provided_policy_once_a_class_exists_at_the_mirror_location(): void
    {
        Gate::policy('App\Models\Editor', PluginProvidedPolicy::class);

        $this->declareAppPolicy('App\Policies\EditorPolicy');

        $this->artisan('shield:generate', [
            '--panel' => 'generator',
            '--option' => 'policies',
            '--resource' => 'EditorResource',
        ])->assertSuccessful();

        $policyPath = app_path('Policies'.DIRECTORY_SEPARATOR.'EditorPolicy.php');

        $this->assertStringContainsString('use App\Models\Editor;', File::get($policyPath));
        $this->assertStringContainsString('class EditorPolicy', File::get($policyPath));
    }

    #[Test]
    public function it_keeps_updating_its_own_policy_on_plain_re_runs_while_the_provided_policy_still_resolves(): void
    {
        Gate::policy('App\Models\Reporter', PluginProvidedPolicy::class);

        $this->declareAppPolicy('App\Policies\ReporterPolicy');

        $this->artisan('shield:generate', [
            '--panel' => 'generator',
            '--option' => 'policies',
            '--resource' => 'ReporterResource',
        ])->assertSuccessful();

        $policyPath = app_path('Policies'.DIRECTORY_SEPARATOR.'ReporterPolicy.php');

        File::put($policyPath, '<?php // stale');

        $this->artisan('shield:generate', [
            '--panel' => 'generator',
            '--option' => 'policies',
            '--resource' => 'ReporterResource',
        ])->assertSuccessful();

        $this->assertStringContainsString('class ReporterPolicy', File::get($policyPath));
        $this->assertStringNotContainsString('stale', File::get($policyPath));
    }

    private function modulePoliciesPath(): string
    {
        return dirname((string) (new ReflectionClass(Item::class))->getFileName(), 2)
            .DIRECTORY_SEPARATOR.'Policies';
    }
}

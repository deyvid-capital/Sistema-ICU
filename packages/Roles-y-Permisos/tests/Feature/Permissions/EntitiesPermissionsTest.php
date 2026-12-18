<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Feature\Permissions;

use CapitalSafi\Shield\Facades\FilamentShield;
use CapitalSafi\Shield\FilamentShield as FilamentShieldManager;
use CapitalSafi\Shield\Tests\Fixtures\CataloguePanelProvider;
use CapitalSafi\Shield\Tests\Fixtures\Pages\Reports;
use CapitalSafi\Shield\Tests\Fixtures\Widgets\RevenueChart;
use CapitalSafi\Shield\Tests\TestCase;
use Filament\Facades\Filament;
use Filament\PanelRegistry;
use PHPUnit\Framework\Attributes\Test;

class EntitiesPermissionsTest extends TestCase
{
    #[Test]
    public function real_transformers_build_the_catalogue_from_real_panel_entities(): void
    {
        $this->setUpCataloguePanel();

        $permissions = FilamentShield::getEntitiesPermissions();

        $this->assertContains('ViewAny:Article', $permissions);
        $this->assertContains('View:Reports', $permissions);
        $this->assertContains('View:RevenueChart', $permissions);
    }

    #[Test]
    public function real_transformers_do_not_leak_page_or_widget_class_names(): void
    {
        $this->setUpCataloguePanel();

        $permissions = FilamentShield::getEntitiesPermissions();

        $this->assertNotContains(Reports::class, $permissions);
        $this->assertNotContains(RevenueChart::class, $permissions);
    }

    #[Test]
    public function real_transformers_include_custom_permissions_from_the_config(): void
    {
        $this->setUpCataloguePanel();

        config()->set('filament-shield.custom_permissions', ['Impersonate:User' => 'Impersonate User']);

        $this->assertContains('Impersonate:User', FilamentShield::getEntitiesPermissions());
    }

    #[Test]
    public function catalogue_assembly_assembles_the_keys_of_every_entity_type_in_merge_order(): void
    {
        $this->assertSame([
            'View:Article',
            'Update:Article',
            'View:Settings',
            'View:IncomeWidget',
            'Impersonate:User',
        ], $this->makeTransformedShield()->getEntitiesPermissions());
    }

    #[Test]
    public function catalogue_assembly_keeps_transformed_entity_class_names_out_of_the_catalogue(): void
    {
        $permissions = $this->makeTransformedShield()->getEntitiesPermissions();

        $this->assertNotContains('App\Filament\Pages\Settings', $permissions);
        $this->assertNotContains('App\Filament\Widgets\IncomeWidget', $permissions);
    }

    #[Test]
    public function catalogue_assembly_skips_entities_without_transformed_permissions(): void
    {
        $shield = new class extends FilamentShieldManager
        {
            public function getAllResourcePermissionsWithLabels(): array
            {
                return ['View:Article' => 'View'];
            }

            public function getPages(): ?array
            {
                return ['App\Filament\Pages\Settings' => ['pageFqcn' => 'App\Filament\Pages\Settings']];
            }

            public function getWidgets(): ?array
            {
                return null;
            }

            public function getCustomPermissions(bool $localized = false): ?array
            {
                return null;
            }
        };

        $this->assertSame(['View:Article'], $shield->getEntitiesPermissions());
    }

    /**
     * Antes era el beforeEach del bloque «permission catalogue through the real transformers».
     */
    private function setUpCataloguePanel(): void
    {
        $this->app->register(CataloguePanelProvider::class);
        $this->app->forgetInstance(PanelRegistry::class);

        $this->declareAppModel('App\Models\Blog\Article');

        Filament::setCurrentPanel('catalogue');
    }

    /**
     * Antes era el beforeEach del bloque «catalogue assembly from transformed entities».
     */
    private function makeTransformedShield(): FilamentShieldManager
    {
        return new class extends FilamentShieldManager
        {
            public function getAllResourcePermissionsWithLabels(): array
            {
                return [
                    'View:Article' => 'View',
                    'Update:Article' => 'Update',
                ];
            }

            public function getPages(): ?array
            {
                return [
                    'App\Filament\Pages\Settings' => [
                        'pageFqcn' => 'App\Filament\Pages\Settings',
                        'permissions' => ['View:Settings' => 'Settings'],
                    ],
                ];
            }

            public function getWidgets(): ?array
            {
                return [
                    'App\Filament\Widgets\IncomeWidget' => [
                        'widgetFqcn' => 'App\Filament\Widgets\IncomeWidget',
                        'permissions' => ['View:IncomeWidget' => 'Income Widget'],
                    ],
                ];
            }

            public function getCustomPermissions(bool $localized = false): ?array
            {
                return ['Impersonate:User' => 'Impersonate User'];
            }
        };
    }
}

<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures\SafiPanel;

use CapitalSafi\Shield\FilamentShieldPlugin;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Clusters\Ajustes\AjustesCluster;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Clusters\Ajustes\Pages\CorreoPage;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Clusters\Inventario\InventarioCluster;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Clusters\Inventario\Resources\EquipoResource;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Clusters\Inventario\Resources\MarcaResource;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Clusters\Inventario\Widgets\StockWidget;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Pages\Escritorio;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Resources\Bitacora\BitacoraResource;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Resources\HuerfanoResource;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Resources\PdfResource;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Resources\ProveedorResource;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Widgets\HijoWidget;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Widgets\PadreWidget;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Widgets\ResumenWidget;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Widgets\SueltoWidget;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Panel con la misma forma que el Sistema ICU: un cluster dentro de un grupo,
 * un cluster oculto que se abre desde el menú de usuario, recursos ocultos,
 * escritorio con widgets y widgets dentro de un cluster.
 */
class SafiPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('safi')
            ->path('safi')
            ->login()
            ->navigationGroups([
                NavigationGroup::make()->label('Operación'),
            ])
            ->userMenuItems([
                Action::make('configuraciones')
                    ->label('Configuraciones')
                    ->url(fn (): string => CorreoPage::getUrl()),
                Action::make('bitacora')
                    ->label('Bitácora')
                    ->url(fn (): string => BitacoraResource::getUrl()),
            ])
            ->resources([
                EquipoResource::class,
                MarcaResource::class,
                ProveedorResource::class,
                PdfResource::class,
                HuerfanoResource::class,
                BitacoraResource::class,
            ])
            ->pages([
                Escritorio::class,
                InventarioCluster::class,
                AjustesCluster::class,
                CorreoPage::class,
            ])
            ->widgets([
                ResumenWidget::class,
                SueltoWidget::class,
                StockWidget::class,
                PadreWidget::class,
                HijoWidget::class,
            ])
            ->plugins([
                FilamentShieldPlugin::capitalSafi()
                    ->entityParents([PdfResource::class => EquipoResource::class]),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}

<?php

namespace SistemaIcu\Documentacion;

use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationBuilder;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use SistemaIcu\Documentacion\Contenido\Menu;
use SistemaIcu\Documentacion\Contracts\Anfitrion;
use SistemaIcu\Documentacion\Filament\Pages\Inicio;
use SistemaIcu\Documentacion\Filament\Pages\VerPagina;
use SistemaIcu\Documentacion\Http\Controllers\BuscarGuiaController;
use SistemaIcu\Documentacion\Http\Controllers\DescargarGuiaPdfController;
use SistemaIcu\Documentacion\Http\Controllers\ImagenGuiaController;

use function Filament\Support\original_request;

/**
 * Panel de la guía de usuario (/guia): pantalla aparte del sistema, con su
 * propio menú lateral y la misma sesión. El tema, el logo y los colores los
 * pone el sistema anfitrión (Anfitrion::personalizarPanel).
 *
 * No tiene login propio: quien no ha iniciado sesión va al login del sistema.
 * El menú es propio (componente `menu`) y se arma con lo que el usuario puede ver.
 */
class DocumentacionPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $panel
            ->id('guia')
            ->path('guia')
            ->topbar(false)
            ->sidebarWidth('18rem')
            ->pages([Inicio::class, VerPagina::class])
            ->authenticatedRoutes(function (): void {
                Route::get('/img/{capitulo}/{archivo}', ImagenGuiaController::class)->name('imagen');
                Route::get('/pdf/{capitulo?}', DescargarGuiaPdfController::class)->name('pdf');
                Route::get('/buscar', BuscarGuiaController::class)->name('buscar');
            })
            ->navigation(fn (NavigationBuilder $builder): NavigationBuilder => $builder)
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_START,
                fn (): string => Blade::render('<x-documentacion-icu::buscador />').$this->menu(),
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);

        return app(Anfitrion::class)->personalizarPanel($panel);
    }

    /**
     * El menú propio de la guía (componente `menu`), con lo que el usuario
     * puede ver. Sustituye al menú de Filament, que en este panel queda vacío.
     */
    private function menu(): string
    {
        $usuario = Filament::auth()->user();
        $peticion = original_request();
        $enPagina = $peticion->routeIs(VerPagina::getRouteName());

        return Blade::render(
            '<x-documentacion-icu::menu :grupos="$grupos" :capitulo-activo="$capituloActivo" :pagina-activa="$paginaActiva" :en-inicio="$enInicio" :url-inicio="$urlInicio" :url-sistema="$urlSistema" />',
            [
                'grupos' => $usuario instanceof User ? app(Menu::class)->para($usuario) : [],
                'capituloActivo' => $enPagina ? $peticion->route('capitulo') : null,
                'paginaActiva' => $enPagina ? $peticion->route('pagina') : null,
                'enInicio' => $peticion->routeIs(Inicio::getRouteName()),
                'urlInicio' => Inicio::getUrl(),
                'urlSistema' => app(Anfitrion::class)->urlDelSistema(),
            ],
        );
    }
}

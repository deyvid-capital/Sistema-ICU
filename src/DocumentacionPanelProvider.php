<?php

namespace SistemaIcu\Documentacion;

use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use SistemaIcu\Documentacion\Contenido\Capitulo;
use SistemaIcu\Documentacion\Contenido\Guia;
use SistemaIcu\Documentacion\Contracts\Anfitrion;
use SistemaIcu\Documentacion\Filament\Pages\Inicio;
use SistemaIcu\Documentacion\Filament\Pages\VerCapitulo;
use SistemaIcu\Documentacion\Http\Controllers\DescargarGuiaPdfController;
use SistemaIcu\Documentacion\Http\Controllers\ImagenGuiaController;

use function Filament\Support\original_request;

/**
 * Panel de la guía de usuario (/guia): pantalla aparte del sistema, con su
 * propio menú lateral y la misma sesión. El tema, el logo y los colores los
 * pone el sistema anfitrión (Anfitrion::personalizarPanel).
 *
 * No tiene login propio: quien no ha iniciado sesión va al login del sistema.
 * El menú se arma con los capítulos que el usuario puede ver.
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
            ->pages([Inicio::class, VerCapitulo::class])
            ->authenticatedRoutes(function (): void {
                Route::get('/img/{capitulo}/{archivo}', ImagenGuiaController::class)->name('imagen');
                Route::get('/pdf/{capitulo?}', DescargarGuiaPdfController::class)->name('pdf');
            })
            ->navigation(fn (NavigationBuilder $builder): NavigationBuilder => $this->navegacion($builder))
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
     * Inicio, los capítulos visibles agrupados por módulo y la vuelta al sistema.
     */
    private function navegacion(NavigationBuilder $builder): NavigationBuilder
    {
        $builder->items([
            NavigationItem::make('Inicio')
                ->icon(Heroicon::OutlinedHome)
                ->url(fn (): string => Inicio::getUrl())
                ->isActiveWhen(fn (): bool => original_request()->routeIs(Inicio::getRouteName())),
        ]);

        $this->capitulosVisibles()
            ->groupBy(fn (Capitulo $capitulo): string => $capitulo->grupo ?? '')
            ->each(function (Collection $capitulos, string $grupo) use ($builder): void {
                $items = $capitulos->map(fn (Capitulo $capitulo): NavigationItem => $this->itemDeCapitulo($capitulo))->values()->all();

                $grupo === ''
                    ? $builder->items($items)
                    : $builder->group(NavigationGroup::make($grupo)->items($items));
            });

        return $builder->group(
            NavigationGroup::make('Sistema')->items([
                NavigationItem::make('Volver al sistema')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->url(fn (): string => app(Anfitrion::class)->urlDelSistema()),
            ]),
        );
    }

    private function itemDeCapitulo(Capitulo $capitulo): NavigationItem
    {
        return NavigationItem::make($capitulo->titulo)
            ->icon($capitulo->icono)
            ->url(fn (): string => VerCapitulo::getUrl(['capitulo' => $capitulo->slug]))
            ->isActiveWhen(fn (): bool => original_request()->routeIs(VerCapitulo::getRouteName())
                && original_request()->route('capitulo') === $capitulo->slug);
    }

    /**
     * @return Collection<string, Capitulo>
     */
    private function capitulosVisibles(): Collection
    {
        $usuario = Filament::auth()->user();

        return $usuario instanceof User
            ? app(Guia::class)->visiblesPara($usuario)
            : collect();
    }
}

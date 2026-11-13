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
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use SistemaIcu\Documentacion\Contenido\Capitulo;
use SistemaIcu\Documentacion\Contenido\Guia;
use SistemaIcu\Documentacion\Contenido\Pagina;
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
 * El menú se arma con las páginas que el usuario puede ver.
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
            ->navigation(fn (NavigationBuilder $builder): NavigationBuilder => $this->navegacion($builder))
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_START,
                fn (): string => Blade::render('<x-documentacion-icu::buscador />'),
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
     * Inicio, páginas visibles agrupadas por módulo y la vuelta al sistema.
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
            ->groupBy(fn (Capitulo $capitulo): string => $capitulo->grupo ?? $capitulo->titulo)
            ->each(function (Collection $capitulos, string $grupo) use ($builder): void {
                // Un solo capítulo en el grupo: páginas directas, sin ítem intermedio (V2).
                $aplanar = $capitulos->count() === 1;

                $items = $capitulos
                    ->flatMap(fn (Capitulo $capitulo): array => $this->itemsDeCapitulo($capitulo, $aplanar))
                    ->values()
                    ->all();

                $builder->group(NavigationGroup::make($grupo)->items($items)->collapsible());
            });

        return $builder->group(
            NavigationGroup::make('Sistema')->items([
                NavigationItem::make('Volver al sistema')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->url(fn (): string => app(Anfitrion::class)->urlDelSistema()),
            ]),
        );
    }

    /**
     * @return list<NavigationItem>
     */
    private function itemsDeCapitulo(Capitulo $capitulo, bool $aplanar = false): array
    {
        $usuario = Filament::auth()->user();

        if (! $usuario instanceof User) {
            return [];
        }

        $paginas = $capitulo->paginasVisiblesPara($usuario);

        if (count($paginas) === 1) {
            // Una sola página: el menú muestra el título del capítulo (R13).
            return [$this->itemDePagina($capitulo, $paginas[0], $capitulo->icono, $capitulo->titulo)];
        }

        if ($aplanar) {
            return array_map(
                fn (Pagina $pagina): NavigationItem => $this->itemDePagina($capitulo, $pagina),
                $paginas,
            );
        }

        return [
            NavigationItem::make($capitulo->titulo)
                ->icon($capitulo->icono ?? Heroicon::OutlinedBookOpen)
                ->childItems(array_map(
                    fn (Pagina $pagina): NavigationItem => $this->itemDePagina($capitulo, $pagina),
                    $paginas,
                ))
                ->isActiveWhen(fn (): bool => original_request()->routeIs(VerPagina::getRouteName())
                    && original_request()->route('capitulo') === $capitulo->slug),
        ];
    }

    private function itemDePagina(
        Capitulo $capitulo,
        Pagina $pagina,
        string|BackedEnum|null $icono = null,
        ?string $etiqueta = null,
    ): NavigationItem {
        return NavigationItem::make($etiqueta ?? $pagina->titulo)
            ->icon($icono ?? Heroicon::OutlinedDocumentText)
            ->url(fn (): string => VerPagina::getUrl([
                'capitulo' => $capitulo->slug,
                'pagina' => $pagina->slug,
            ]))
            ->isActiveWhen(fn (): bool => original_request()->routeIs(VerPagina::getRouteName())
                && original_request()->route('capitulo') === $capitulo->slug
                && (original_request()->route('pagina') === $pagina->slug
                    || (original_request()->route('pagina') === null && $capitulo->paginaVisible(Filament::auth()->user())?->slug === $pagina->slug)));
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

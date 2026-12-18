<?php

namespace CapitalSafi\Apariencia;

use CapitalSafi\Apariencia\Filament\Pages\ManageAppearance;
use CapitalSafi\Apariencia\Filament\Pages\MyAppearance;
use CapitalSafi\Apariencia\Support\StudioBrand;
use CapitalSafi\Apariencia\Support\StudioTheme;
use Closure;
use Filament\Actions\Action;
use Filament\Contracts\Plugin;
use Filament\Enums\UserMenuPosition;
use Filament\FontProviders\GoogleFontProvider;
use Filament\FontProviders\LocalFontProvider;
use Filament\Panel;
use Filament\Support\Facades\FilamentAsset;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;

class AparienciaPlugin implements Plugin
{
    protected ?Closure $canCustomize = null;

    protected bool $hasSettingsPage = true;

    protected bool $hasPersonalAppearance = true;

    protected ?Closure $canUsePersonalAppearance = null;

    protected bool $hasSettingsNavigation = false;

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): ?static
    {
        $panel = filament()->getCurrentOrDefaultPanel();

        return $panel?->hasPlugin('apariencia') ? $panel->getPlugin('apariencia') : null;
    }

    public function getId(): string
    {
        return 'apariencia';
    }

    /**
     * Quién puede ver y editar la apariencia global (la de todos). Sin este
     * callback nadie puede editarla.
     */
    public function canCustomize(?Closure $callback): static
    {
        $this->canCustomize = $callback;

        return $this;
    }

    public function userCanCustomize(): bool
    {
        return $this->canCustomize ? (bool) app()->call($this->canCustomize) : false;
    }

    public function settingsPage(bool $condition = true): static
    {
        $this->hasSettingsPage = $condition;

        return $this;
    }

    public function hasSettingsPage(): bool
    {
        return $this->hasSettingsPage;
    }

    /**
     * Muestra la página de apariencia global en el menú lateral. Por defecto
     * solo aparece en el menú de usuario, junto al resto de configuraciones.
     */
    public function settingsNavigation(bool $condition = true): static
    {
        $this->hasSettingsNavigation = $condition;

        return $this;
    }

    public function hasSettingsNavigation(): bool
    {
        return $this->hasSettingsNavigation;
    }

    public function personalAppearance(bool $condition = true): static
    {
        $this->hasPersonalAppearance = $condition;

        return $this;
    }

    public function hasPersonalAppearance(): bool
    {
        return $this->hasPersonalAppearance;
    }

    /**
     * Quién puede elegir su propia apariencia. Sin este callback, cualquier usuario
     * autenticado. Quien no puede, ve la apariencia global aunque haya guardado una propia.
     */
    public function canUsePersonalAppearance(?Closure $callback): static
    {
        $this->canUsePersonalAppearance = $callback;

        return $this;
    }

    public function userCanUsePersonalAppearance(): bool
    {
        return $this->canUsePersonalAppearance ? (bool) app()->call($this->canUsePersonalAppearance) : true;
    }

    public function register(Panel $panel): void
    {
        $panel
            ->colors(fn (): array => [
                ...collect(StudioTheme::SEMANTIC_COLORS)
                    ->mapWithKeys(fn (string $name) => [$name => StudioTheme::color($name)])
                    ->all(),
                'gray' => StudioTheme::grayPalette(),
            ])
            // Lato viene embebida en el paquete; el resto de fuentes, de Google.
            ->font(
                fn (): string => StudioTheme::fontFor(),
                url: fn (): ?string => StudioTheme::isLocalFont()
                    ? FilamentAsset::getStyleHref('apariencia-fonts', 'capitalsafi/filament-apariencia')
                    : null,
                provider: fn (): string => StudioTheme::isLocalFont() ? LocalFontProvider::class : GoogleFontProvider::class,
            )
            ->darkMode(
                fn (): bool => StudioTheme::hasDarkMode(),
                isForced: fn (): bool => StudioTheme::isDarkModeForced(),
            )
            ->defaultThemeMode(StudioTheme::defaultThemeMode())
            ->sidebarCollapsibleOnDesktop(fn (): bool => StudioTheme::isSidebarCollapsible())
            // Con barra superior, el menú de usuario va arriba; sin ella, al pie
            // del sidebar (incluido el selector de modo claro/oscuro).
            ->topbar(fn (): bool => StudioTheme::hasTopbar())
            ->userMenu(position: fn (): UserMenuPosition => StudioTheme::hasTopbar() ? UserMenuPosition::Topbar : UserMenuPosition::Sidebar)
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => view('apariencia::styles'),
            )
            ->pages([
                ...($this->hasSettingsPage() ? [ManageAppearance::class] : []),
                ...($this->hasPersonalAppearance() ? [MyAppearance::class] : []),
            ])
            ->userMenuItems([
                ...($this->hasSettingsPage() ? [
                    'apariencia' => Action::make('apariencia')
                        ->label(fn (): string => __('Dashboard appearance'))
                        ->icon('heroicon-o-paint-brush')
                        ->url(fn (): string => ManageAppearance::getUrl())
                        ->visible(fn (): bool => ManageAppearance::canAccess()),
                ] : []),
                ...($this->hasPersonalAppearance() ? [
                    'studio-appearance' => Action::make('studio-appearance')
                        ->label(fn (): string => __('My appearance'))
                        ->icon('heroicon-o-swatch')
                        ->url(fn (): string => MyAppearance::getUrl())
                        ->visible(fn (): bool => MyAppearance::canAccess()),
                ] : []),
            ]);
    }

    public function boot(Panel $panel): void
    {
        $fallbackFavicon = $panel->getFavicon();
        $fallbackLogo = $panel->getBrandLogo();
        $fallbackDarkLogo = $panel->getDarkModeBrandLogo();
        $fallbackHeight = $panel->getBrandLogoHeight();

        $panel
            ->favicon(fn (): ?string => StudioBrand::faviconUrl() ?? $fallbackFavicon)
            ->brandLogo(function () use ($fallbackLogo): string|Htmlable|null {
                return StudioBrand::logoUrl(dark: false) ?? $fallbackLogo;
            })
            ->darkModeBrandLogo(function () use ($fallbackDarkLogo, $fallbackLogo): string|Htmlable|null {
                return StudioBrand::logoUrl(dark: true)
                    ?? $fallbackDarkLogo
                    ?? StudioBrand::logoUrl(dark: false)
                    ?? $fallbackLogo;
            })
            ->brandLogoHeight(fn (): ?string => StudioBrand::logoHeight() ?? $fallbackHeight);
    }
}

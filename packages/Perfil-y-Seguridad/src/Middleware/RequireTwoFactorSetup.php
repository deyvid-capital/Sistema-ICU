<?php

namespace CapitalSafi\Breezy\Middleware;

use CapitalSafi\Breezy\BreezyPlugin;
use CapitalSafi\Breezy\Contracts\TwoFactorAuthenticatable;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si el 2FA es obligatorio para el usuario y aún no está confirmado,
 * redirige al asistente del panel actual (no asume el id "admin").
 *
 * En un panel **sin** Breezy (p. ej. la guía de usuario) se indica el panel donde se configura
 * el 2FA: `RequireTwoFactorSetup::class.':admin'`. Así ese panel también exige el 2FA y manda
 * al asistente del panel principal.
 */
class RequireTwoFactorSetup
{
    public function handle(Request $request, Closure $next, ?string $setupPanelId = null): Response
    {
        $panel = $setupPanelId !== null
            ? Filament::getPanel($setupPanelId)
            : Filament::getCurrentOrDefaultPanel();

        if (! $panel?->hasPlugin('filament-breezy')) {
            return $next($request);
        }

        /** @var BreezyPlugin $plugin */
        $plugin = $panel->getPlugin('filament-breezy');
        if (! $plugin->hasRequiredTwoFactorOption()) {
            return $next($request);
        }

        $user = Filament::auth()->user() ?? $request->user();
        if ($user === null || ! $user instanceof TwoFactorAuthenticatable) {
            return $next($request);
        }

        if (! $plugin->isTwoFactorRequired($user)) {
            return $next($request);
        }

        if ($this->hasConfirmedTwoFactorIn($user, $plugin->scopeTwoFactorAuthenticationToPanel() ? $panel->getId() : null)) {
            return $next($request);
        }

        $currentPanelId = Filament::getCurrentOrDefaultPanel()->getId();

        if ($this->isAllowedRoute($request, $panel->getId()) || $this->isAllowedRoute($request, $currentPanelId)) {
            return $next($request);
        }

        if ($plugin->shouldUseSetupWizard()) {
            return redirect()->route('filament.'.$panel->getId().'.auth.setup-two-factor');
        }

        // Sin asistente, el 2FA se activa desde «Mi perfil».
        $profileRoute = 'filament.'.$panel->getId().'.pages.'.$plugin->slug();

        if ($request->routeIs($profileRoute) || ! Route::has($profileRoute)) {
            return $next($request);
        }

        return redirect()->route($profileRoute);
    }

    /**
     * Confirmado en el panel donde se configura el 2FA (no en el panel actual, que puede no
     * tener Breezy). `null` = en cualquier panel (`scopeToPanel: false`).
     */
    protected function hasConfirmedTwoFactorIn(TwoFactorAuthenticatable $user, ?string $panelId): bool
    {
        return $user->breezySessions()
            ->withoutGlobalScopes()
            ->when($panelId !== null, fn ($query) => $query->where('panel_id', $panelId))
            ->whereNotNull('two_factor_secret')
            ->whereNotNull('two_factor_confirmed_at')
            ->exists();
    }

    protected function isAllowedRoute(Request $request, string $panelId): bool
    {
        return $request->routeIs(
            "filament.{$panelId}.auth.setup-two-factor",
            "filament.{$panelId}.auth.logout",
            '*livewire.update',
            '*livewire.upload-file',
        );
    }
}

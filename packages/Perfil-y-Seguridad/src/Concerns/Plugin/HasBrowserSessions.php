<?php

namespace CapitalSafi\Breezy\Concerns\Plugin;

trait HasBrowserSessions
{
    protected bool $browserSessions = false;

    protected ?string $browserSessionsHeading = null;

    protected ?string $browserSessionsDescription = null;

    public function enableBrowserSessions(bool $condition = true): static
    {
        $this->browserSessions = $condition;

        return $this;
    }

    /**
     * Sección «Sesiones del navegador» de «Mi perfil». Lo que no se pasa conserva su valor.
     */
    public function browserSessions(bool $enabled = true, ?string $heading = null, ?string $description = null): static
    {
        $this->browserSessions = $enabled;
        $this->browserSessionsHeading = $heading ?? $this->browserSessionsHeading;
        $this->browserSessionsDescription = $description ?? $this->browserSessionsDescription;

        return $this;
    }

    public function getBrowserSessionsHeading(): string
    {
        return $this->browserSessionsHeading ?? __('filament-breezy::default.profile.browser_sessions.heading');
    }

    public function getBrowserSessionsDescription(): string
    {
        return $this->browserSessionsDescription ?? __('filament-breezy::default.profile.browser_sessions.subheading');
    }
}

<?php

namespace CapitalSafi\Breezy\Filament\Schemas;

use CapitalSafi\Breezy\Support\UserSessions;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Lista de sesiones activas del usuario del registro: navegador, plataforma, IP y hace cuánto.
 * Todo dato que viene de la sesión (user-agent, IP) se escapa.
 */
class ActiveSessionsEntry extends TextEntry
{
    public static function make(?string $name = 'active_sessions'): static
    {
        return parent::make($name);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('filament-breezy::default.admin.sessions.label'))
            ->html()
            ->state(fn (?Model $record): HtmlString|string => $record instanceof Authenticatable
                ? static::renderList(UserSessions::for($record)->active())
                : __('filament-breezy::default.admin.sessions.none'));
    }

    /**
     * @param  Collection<int, array{id: string, ip_address: ?string, browser: ?string, platform: ?string, is_desktop: bool, is_mobile: bool, last_active: int}>  $sessions
     */
    public static function renderList(Collection $sessions): HtmlString|string
    {
        if ($sessions->isEmpty()) {
            return __('filament-breezy::default.admin.sessions.none');
        }

        $items = $sessions->map(function (array $session): string {
            $device = trim(
                ($session['browser'] ?? __('filament-breezy::default.admin.sessions.unknown_browser'))
                .' · '.
                ($session['platform'] ?? __('filament-breezy::default.admin.sessions.unknown_platform')),
                ' ·',
            );
            $ip = $session['ip_address'] ?? __('filament-breezy::default.admin.sessions.unknown_ip');
            $lastActive = Carbon::createFromTimestamp($session['last_active'])->diffForHumans();

            return '<li>'.e($device).' — '.e($ip).' — '.e($lastActive).'</li>';
        })->implode('');

        return new HtmlString('<ul class="list-disc ps-4 space-y-1">'.$items.'</ul>');
    }
}

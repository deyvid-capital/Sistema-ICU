<?php

namespace CapitalSafi\Breezy\Support;

use CapitalSafi\Breezy\Agent;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sesiones de **cualquier** usuario en la tabla de sesiones de Laravel, para que un
 * administrador las vea o las cierre. «Mi perfil» sigue usando las del usuario actual.
 *
 * Solo funciona con el driver de sesión `database`; con otro driver no hay nada que listar.
 */
final class UserSessions
{
    public function __construct(protected Authenticatable $user) {}

    public static function for(Authenticatable $user): self
    {
        return new self($user);
    }

    public static function isSupported(): bool
    {
        return config('session.driver') === 'database';
    }

    /**
     * @return Collection<int, array{id: string, ip_address: ?string, browser: ?string, platform: ?string, is_desktop: bool, is_mobile: bool, last_active: int}>
     */
    public function active(): Collection
    {
        if (! self::isSupported()) {
            return collect();
        }

        return $this->query()
            ->latest('last_activity')
            ->get()
            ->map(function (object $session): array {
                $agent = tap(new Agent, fn (Agent $agent) => $agent->setUserAgent($session->user_agent ?? ''));

                return [
                    'id' => (string) $session->id,
                    'ip_address' => $session->ip_address !== null ? (string) $session->ip_address : null,
                    'browser' => $agent->browser() ?: null,
                    'platform' => $agent->platform() ?: null,
                    'is_desktop' => $agent->isDesktop(),
                    'is_mobile' => $agent->isMobile(),
                    'last_active' => (int) $session->last_activity,
                ];
            })
            ->values();
    }

    public function hasActive(): bool
    {
        return self::isSupported() && $this->query()->exists();
    }

    /**
     * Cierra todas las sesiones del usuario. Devuelve cuántas se eliminaron.
     */
    public function terminate(): int
    {
        if (! self::isSupported()) {
            return 0;
        }

        return $this->query()->delete();
    }

    protected function query(): Builder
    {
        return DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $this->user->getAuthIdentifier());
    }
}

<?php

namespace CapitalSafi\Breezy\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Un administrador cerró todas las sesiones de un usuario.
 */
class SessionsTerminated
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Authenticatable $user,
        public ?Authenticatable $actor,
        public int $count,
    ) {}
}

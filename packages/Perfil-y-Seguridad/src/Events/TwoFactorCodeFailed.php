<?php

namespace CapitalSafi\Breezy\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TwoFactorCodeFailed
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  'challenge'|'setup'|'profile'  $context
     */
    public function __construct(
        public Authenticatable $user,
        public string $context,
    ) {}
}

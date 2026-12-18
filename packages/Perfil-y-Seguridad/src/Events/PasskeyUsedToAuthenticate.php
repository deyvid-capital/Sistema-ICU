<?php

namespace CapitalSafi\Breezy\Events;

use CapitalSafi\Breezy\Models\Passkey;
use Illuminate\Foundation\Events\Dispatchable;

class PasskeyUsedToAuthenticate
{
    use Dispatchable;

    public function __construct(
        public Passkey $passkey,
    ) {}
}

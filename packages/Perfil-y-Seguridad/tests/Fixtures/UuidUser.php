<?php

namespace CapitalSafi\Breezy\Tests\Fixtures;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * Usuario con clave UUID, como en Sistema ICU.
 */
class UuidUser extends TestUser
{
    use HasUuids;

    protected $table = 'users';
}

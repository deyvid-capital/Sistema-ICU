<?php

namespace CapitalSafi\Apariencia\Tests\Fixtures;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * Usuario con clave UUID, como en Sistema ICU: el paquete original solo
 * admitía IDs enteros.
 */
class UuidUser extends User
{
    use HasUuids;

    protected $table = 'users';
}

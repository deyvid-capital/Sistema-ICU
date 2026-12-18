<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures\Models;

use CapitalSafi\Shield\Concerns\HasFastPermissionChecks;
use Spatie\Permission\Traits\HasRoles;

/**
 * Usuario con las consultas rápidas de permisos de Capital SAFI.
 */
class FastUser extends User
{
    use HasFastPermissionChecks, HasRoles {
        HasFastPermissionChecks::hasPermissionTo insteadof HasRoles;
        HasRoles::hasPermissionTo as protected spatieHasPermissionTo;
    }

    protected $table = 'users';

    protected string $guard_name = 'web';
}

<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\NivelAcceso;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Niveles de acceso: sin pantalla propia; se crean, editan y eliminan desde el
 * selector del formulario de acceso a sistema (grupo «Niveles de acceso» en Shield).
 */
class NivelAccesoPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AccesoSistema');
    }

    public function view(AuthUser $authUser, NivelAcceso $nivelAcceso): bool
    {
        return $authUser->can('ViewAny:AccesoSistema');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:NivelAcceso');
    }

    public function update(AuthUser $authUser, NivelAcceso $nivelAcceso): bool
    {
        return $authUser->can('Update:NivelAcceso');
    }

    public function delete(AuthUser $authUser, NivelAcceso $nivelAcceso): bool
    {
        return $authUser->can('Delete:NivelAcceso');
    }
}

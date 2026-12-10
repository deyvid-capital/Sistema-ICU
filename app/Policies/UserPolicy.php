<?php

namespace App\Policies;

use App\Enums\PermisoSeguridadUsuario;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class UserPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:User');
    }

    public function view(AuthUser $authUser): bool
    {
        return $authUser->can('View:User');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:User');
    }

    public function update(AuthUser $authUser): bool
    {
        return $authUser->can('Update:User');
    }

    public function delete(AuthUser $authUser): bool
    {
        return $authUser->can('Delete:User');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:User');
    }

    public function restore(AuthUser $authUser): bool
    {
        return $authUser->can('Restore:User');
    }

    public function forceDelete(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDelete:User');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:User');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:User');
    }

    /**
     * Entrar a la página Seguridad: basta con el permiso de una de sus pestañas.
     */
    public function manageSecurity(AuthUser $authUser): bool
    {
        return PermisoSeguridadUsuario::permiteAlguno($authUser);
    }

    public function manageAccess(AuthUser $authUser): bool
    {
        return PermisoSeguridadUsuario::Acceso->permite($authUser);
    }

    public function manageRoles(AuthUser $authUser): bool
    {
        return PermisoSeguridadUsuario::Roles->permite($authUser);
    }

    public function manageTwoFactor(AuthUser $authUser): bool
    {
        return PermisoSeguridadUsuario::DosFactores->permite($authUser);
    }

    public function manageSessions(AuthUser $authUser): bool
    {
        return PermisoSeguridadUsuario::Sesiones->permite($authUser);
    }

    public function manageFortitoken(AuthUser $authUser): bool
    {
        return PermisoSeguridadUsuario::Fortitoken->permite($authUser);
    }

    public function manageNotifications(AuthUser $authUser): bool
    {
        return PermisoSeguridadUsuario::Notificaciones->permite($authUser);
    }
}

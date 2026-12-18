<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Concerns;

use BackedEnum;
use CapitalSafi\Shield\Support\PermissionSnapshot;
use Spatie\Permission\Contracts\Permission;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\PermissionRegistrar;

/**
 * Consultas de permisos rápidas para el modelo de usuario.
 *
 * La primera consulta lee todos los permisos del usuario en dos consultas
 * ({@see PermissionSnapshot}); las siguientes son una búsqueda en un arreglo.
 * Responde exactamente lo mismo que Spatie: `true`/`false`, y
 * `PermissionDoesNotExist` si el permiso no existe para ese guard.
 *
 * Uso (el modelo ya usa `HasRoles`):
 *
 * ```php
 * use HasRoles, HasFastPermissionChecks {
 *     HasFastPermissionChecks::hasPermissionTo insteadof HasRoles;
 *     HasRoles::hasPermissionTo as protected spatieHasPermissionTo;
 * }
 * ```
 *
 * Reglas de seguridad (no romperlas):
 *  - Los permisos viven en la instancia, nunca en estado estático: dos usuarios
 *    jamás comparten respuestas, ni en workers de cola ni en Octane.
 *  - Se releen cuando cambian los roles o permisos directos del usuario
 *    (`unsetRelation`/`setRelation` que hace Spatie en assign/remove/sync).
 *  - Se releen en todas las instancias cuando Spatie olvida su caché (editar un
 *    rol, `permission:cache-reset`): el service provider escucha `KeyForgotten`.
 *  - No sobreviven a la serialización (`initializeHasFastPermissionChecks`).
 *  - IDs, UUIDs, objetos `Permission`, equipos y comodines: decide Spatie.
 */
trait HasFastPermissionChecks
{
    protected ?PermissionSnapshot $permissionSnapshot = null;

    public function initializeHasFastPermissionChecks(): void
    {
        $this->permissionSnapshot = null;
    }

    public function forgetPermissionSnapshot(): void
    {
        $this->permissionSnapshot = null;
    }

    /**
     * @param  string|int|Permission|BackedEnum  $permission
     *
     * @throws PermissionDoesNotExist
     */
    public function hasPermissionTo($permission, ?string $guardName = null): bool
    {
        $name = match (true) {
            $permission instanceof BackedEnum => (string) $permission->value,
            is_string($permission) => $permission,
            default => null,
        };

        if ($name === null || PermissionRegistrar::isUid($name) || ! PermissionSnapshot::isSupported() || ! $this->exists) {
            return $this->spatieHasPermissionTo($permission, $guardName);
        }

        $guard = $guardName ?? $this->getDefaultGuardName();
        $snapshot = $this->currentPermissionSnapshot();

        if (! $snapshot->exists($name, $guard)) {
            throw PermissionDoesNotExist::create($name, $guard);
        }

        return $snapshot->grants($name, $guard);
    }

    /**
     * @param  string  $relation
     * @return $this
     */
    public function setRelation($relation, $value)
    {
        $this->forgetPermissionSnapshotFor($relation);

        return parent::setRelation($relation, $value);
    }

    /**
     * @param  string  $relation
     * @return $this
     */
    public function unsetRelation($relation)
    {
        $this->forgetPermissionSnapshotFor($relation);

        return parent::unsetRelation($relation);
    }

    /**
     * @param  array<string, mixed>  $relations
     * @return $this
     */
    public function setRelations(array $relations)
    {
        $this->permissionSnapshot = null;

        return parent::setRelations($relations);
    }

    /**
     * @return $this
     */
    public function unsetRelations()
    {
        $this->permissionSnapshot = null;

        return parent::unsetRelations();
    }

    protected function currentPermissionSnapshot(): PermissionSnapshot
    {
        if ($this->permissionSnapshot === null || $this->permissionSnapshot->isStale()) {
            $this->permissionSnapshot = PermissionSnapshot::for($this);
        }

        return $this->permissionSnapshot;
    }

    protected function forgetPermissionSnapshotFor(string $relation): void
    {
        if (in_array($relation, ['roles', 'permissions'], true)) {
            $this->permissionSnapshot = null;
        }
    }
}

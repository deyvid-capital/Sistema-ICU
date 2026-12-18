<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Resources\Roles\Concerns;

use CapitalSafi\Shield\Facades\FilamentShield;
use CapitalSafi\Shield\FilamentShieldPlugin;
use CapitalSafi\Shield\Support\PermissionCatalog;
use CapitalSafi\Shield\Support\Utils;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

/**
 * Guardado de permisos de un rol (Capital SAFI).
 *
 * Diferencias con el original:
 *  - **Lista blanca.** El original guardaba como permiso cualquier clave que
 *    llegara en el formulario (el state de Livewire lo controla el navegador)
 *    y la creaba con `firstOrCreate`. Aquí solo se aceptan los permisos que
 *    Shield conoce.
 *  - **Pocas consultas.** El original hacía un `firstOrCreate` por permiso
 *    (≈500 consultas para un super administrador); aquí son una o dos.
 *  - Con la vista agrupada se lee el state crudo (`$this->data`): las filas que
 *    un filtro oculta no se deshidratan y sus permisos se perderían.
 */
trait SyncsRolePermissions
{
    public Collection $permissions;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function extractRolePermissions(array $data): array
    {
        $this->permissions = $this->permissionNamesFrom($data);

        $tenantKey = Utils::getTenantModelForeignKey();

        if (Utils::isTenancyEnabled() && Arr::has($data, $tenantKey) && filled($data[$tenantKey])) {
            return Arr::only($data, ['name', 'guard_name', $tenantKey]);
        }

        return Arr::only($data, ['name', 'guard_name']);
    }

    protected function syncRolePermissions(): void
    {
        /** @var Role $role */
        $role = $this->record;

        $role->syncPermissions(PermissionCatalog::resolvePermissions(
            $this->permissions,
            $role->guard_name ?: Utils::getFilamentAuthGuard(),
        ));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, string>
     */
    protected function permissionNamesFrom(array $data): Collection
    {
        if (FilamentShieldPlugin::get()->hasGroupedPermissions()) {
            return app(PermissionCatalog::class)->permissionNamesFromState(
                is_array($this->data ?? null) ? $this->data : $data,
            );
        }

        $known = array_flip(FilamentShield::getEntitiesPermissions() ?? []);
        $ignored = ['name', 'guard_name', 'select_all', Utils::getTenantModelForeignKey()];

        return collect(Arr::except($data, $ignored))
            ->flatten()
            ->filter(fn (mixed $name): bool => is_string($name) && isset($known[$name]))
            ->unique()
            ->values();
    }
}

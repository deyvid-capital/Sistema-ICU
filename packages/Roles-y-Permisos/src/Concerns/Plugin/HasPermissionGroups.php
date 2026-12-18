<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Concerns\Plugin;

/**
 * Opciones de la vista agrupada de permisos (Capital SAFI).
 */
trait HasPermissionGroups
{
    protected bool $groupedPermissions = false;

    /** @var array<class-string, class-string> */
    protected array $entityParents = [];

    /** @var array<string, string> */
    protected array $panelLabels = [];

    /**
     * Muestra los permisos agrupados según dónde los ve el usuario (cluster,
     * grupo del menú, menú de usuario…) en lugar de las pestañas del original.
     */
    public function groupedPermissions(bool $condition = true): static
    {
        $this->groupedPermissions = $condition;

        return $this;
    }

    public function hasGroupedPermissions(): bool
    {
        return $this->groupedPermissions;
    }

    /**
     * Recursos, páginas o widgets que no están en ningún menú y se usan desde
     * otra pantalla. Se muestran junto a esa pantalla.
     *
     * ```php
     * ->entityParents([
     *     PdfEquipoResource::class => EquipoResource::class,
     * ])
     * ```
     *
     * @param  array<class-string, class-string>  $parents
     */
    public function entityParents(array $parents): static
    {
        $this->entityParents = [...$this->entityParents, ...$parents];

        return $this;
    }

    /**
     * @return array<class-string, class-string>
     */
    public function getEntityParents(): array
    {
        return $this->entityParents;
    }

    /**
     * Nombre de cada panel cuando el formulario muestra permisos de varios
     * paneles (`discover_all_*`). Por defecto, el ID del panel en título.
     *
     * @param  array<string, string>  $labels  ID del panel => nombre
     */
    public function panelLabels(array $labels): static
    {
        $this->panelLabels = [...$this->panelLabels, ...$labels];

        return $this;
    }

    /**
     * @return array<string, string>
     */
    public function getPanelLabels(): array
    {
        return $this->panelLabels;
    }
}

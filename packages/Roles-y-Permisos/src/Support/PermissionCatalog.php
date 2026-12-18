<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Support;

use BackedEnum;
use CapitalSafi\Shield\Facades\FilamentShield;
use CapitalSafi\Shield\FilamentShieldPlugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Throwable;

/**
 * Catálogo de permisos agrupado por ubicación, precalculado una vez por
 * request para el formulario de roles.
 *
 * - Una **sección** por lugar donde el usuario ve las cosas: cada cluster, cada
 *   grupo del menú lateral, el menú de usuario, las pantallas ocultas…
 * - Una **fila** por recurso; las páginas y los widgets de una sección van
 *   juntos en una fila; cada grupo de permisos personalizados es una fila.
 * - Cada fila es un campo del formulario. {@see fields()} es la lista blanca de
 *   lo que se puede guardar: nada fuera de ella llega a la base de datos.
 *
 * @phpstan-type Row array{field: string, type: string, label: string, description: ?string, icon: string|BackedEnum|null, options: array<string, string>, haystack: string, order: list<int|string>}
 * @phpstan-type Section array{key: string, heading: string, description: string, icon: string|BackedEnum|null, order: list<int|string>, rows: list<Row>}
 */
final class PermissionCatalog
{
    public const string TYPE_RESOURCE = 'resource';

    public const string TYPE_PAGES = 'pages';

    public const string TYPE_WIDGETS = 'widgets';

    public const string TYPE_CUSTOM = 'custom';

    /** @var array<string, Section>|null */
    private ?array $sections = null;

    /** @var array<string, list<string>>|null */
    private ?array $fields = null;

    /** @var array<string, array<string, int>> */
    private array $grantedNames = [];

    /**
     * Modelos de permiso en una o dos consultas, creando los que falten.
     *
     * @param  Collection<int, string>  $names
     * @return Collection<int, Model>
     */
    public static function resolvePermissions(Collection $names, string $guard): Collection
    {
        if ($names->isEmpty()) {
            return collect();
        }

        $model = Utils::getPermissionModel();

        $existing = $model::query()
            ->whereIn('name', $names->all())
            ->where('guard_name', $guard)
            ->get();

        $created = $names
            ->diff($existing->pluck('name'))
            ->map(fn (string $name): Model => $model::create([
                'name' => $name,
                'guard_name' => $guard,
            ]));

        return $existing->concat($created)->values();
    }

    /**
     * @return array<string, Section>
     */
    public function sections(): array
    {
        return $this->sections ??= $this->build();
    }

    /**
     * @return Section|null
     */
    public function section(string $key): ?array
    {
        return $this->sections()[$key] ?? null;
    }

    /**
     * Campo del formulario => permisos que admite. Es la lista blanca del guardado.
     *
     * @return array<string, list<string>>
     */
    public function fields(): array
    {
        if ($this->fields !== null) {
            return $this->fields;
        }

        $fields = [];

        foreach ($this->sections() as $section) {
            foreach ($section['rows'] as $row) {
                $fields[$row['field']] = array_keys($row['options']);
            }
        }

        return $this->fields = $fields;
    }

    /**
     * Opciones del filtro de secciones, en el orden del formulario.
     *
     * @return array<string, string>
     */
    public function sectionOptions(): array
    {
        return array_map(fn (array $section): string => $section['description'], $this->sections());
    }

    public function permissionCount(): int
    {
        return collect($this->fields())->flatten()->unique()->count();
    }

    /**
     * Nombres de los permisos que el rol ya tiene, indexados para `isset()`.
     * Una consulta por rol y por request.
     *
     * @return array<string, int>
     */
    public function grantedNames(?Model $record): array
    {
        if (! $record instanceof Model || ! $record->exists) {
            return [];
        }

        return $this->grantedNames[(string) $record->getKey()] ??= $record->permissions() // @phpstan-ignore method.notFound
            ->pluck('name')
            ->flip()
            ->all();
    }

    /**
     * @param  Row  $row
     */
    public function rowMatches(array $row, ?string $search, ?string $estado, ?Model $record): bool
    {
        if (filled($search) && ! str_contains($row['haystack'], Str::lower(Str::ascii(trim($search))))) {
            return false;
        }

        if (blank($estado)) {
            return true;
        }

        $hasPermissions = array_intersect_key($row['options'], $this->grantedNames($record)) !== [];

        return match ($estado) {
            'con_permisos' => $hasPermissions,
            'sin_permisos' => ! $hasPermissions,
            default => true,
        };
    }

    /**
     * Saca los nombres de permiso del state del formulario.
     *
     * Recorre solo los campos de la lista blanca y, dentro de cada uno, solo
     * sus permisos válidos: el state de Livewire lo controla el navegador y
     * cualquier otra clave se descarta.
     *
     * @param  array<string, mixed>  $state
     * @return Collection<int, string>
     */
    public function permissionNamesFromState(array $state): Collection
    {
        $names = [];

        foreach ($this->fields() as $field => $permissions) {
            $selected = $state[$field] ?? null;

            if (! is_array($selected) || $selected === []) {
                continue;
            }

            foreach (array_intersect($permissions, $selected) as $name) {
                $names[$name] = true;
            }
        }

        return collect(array_keys($names));
    }

    /**
     * @param  list<int|string>  $a
     * @param  list<int|string>  $b
     */
    private static function compareOrder(array $a, array $b): int
    {
        foreach ($a as $index => $value) {
            $other = $b[$index] ?? null;

            if ($other === null) {
                return 1;
            }

            $result = (is_int($value) && is_int($other))
                ? $value <=> $other
                : strnatcasecmp((string) $value, (string) $other);

            if ($result !== 0) {
                return $result;
            }
        }

        return count($a) <=> count($b);
    }

    /**
     * Texto en minúsculas y sin tildes: «celulares» encuentra «Celulares» y
     * «configuracion» encuentra «Configuración».
     *
     * @param  list<string>  $parts
     */
    private static function searchable(array $parts): string
    {
        return Str::lower(Str::ascii(implode(' ', array_unique(array_filter($parts)))));
    }

    /**
     * @return array<string, Section>
     */
    private function build(): array
    {
        $plugin = $this->plugin();
        $localized = $plugin?->hasLocalizedPermissionLabels() ?? false;
        $panels = $this->panels();
        $locators = [];

        foreach ($panels as $panel) {
            $locators[$panel->getId()] = new EntityLocator(
                panel: $panel,
                parents: $plugin?->getEntityParents() ?? [],
                panelLabel: count($panels) > 1 ? $this->panelLabel($panel) : null,
            );
        }

        /** @var array<string, array{section: array<string, mixed>, rows: array<string, array<string, mixed>>}> $sections */
        $sections = [];
        $resourceRows = [];

        foreach (FilamentShield::getResources() ?? [] as $entity) {
            $resource = $entity['resourceFqcn'];
            $locator = $this->locatorFor($resource, $locators, 'getResources');
            $location = $locator->locate($resource);
            $label = $location['title'] ?? $locator->labelOf($resource);
            $options = FilamentShield::getResourcePermissionsWithLabels($resource) ?? [];

            $row = $this->row(
                field: 'resource__' . str_replace('\\', '_', $resource),
                type: self::TYPE_RESOURCE,
                label: $label,
                description: $this->describe($location, Utils::showModelPath($resource) ?: null),
                icon: $locator->iconOf($resource),
                options: $options,
                order: $this->rowOrder($location, $label, 0),
                extraSearch: [$entity['model'], $location['subgroup'] ?? ''],
            );

            $this->addRow($sections, $location['section'], $row);
            $resourceRows[$resource] = [$location, $row['order']];
        }

        $this->addSingles($sections, $locators, FilamentShield::getPages() ?? [], 'pageFqcn', self::TYPE_PAGES, 'getPages');
        $this->addSingles($sections, $locators, FilamentShield::getWidgets() ?? [], 'widgetFqcn', self::TYPE_WIDGETS, 'getWidgets');
        $this->addCustomGroups($sections, $locators, $resourceRows, $localized);

        uasort($sections, fn (array $a, array $b): int => self::compareOrder($a['section']['order'], $b['section']['order']));

        $built = [];

        foreach ($sections as $key => $section) {
            // Buscar «configuración» también encuentra las filas de esa sección.
            $sectionText = ' ' . self::searchable([$section['section']['heading'], ...$section['section']['breadcrumb']]);
            $rows = array_map(
                fn (array $row): array => [...$row, 'haystack' => $row['haystack'] . $sectionText],
                array_values($section['rows']),
            );
            usort($rows, fn (array $a, array $b): int => self::compareOrder($a['order'], $b['order']));

            $built[$key] = [
                'key' => $key,
                'heading' => $section['section']['heading'],
                'description' => implode(' › ', $section['section']['breadcrumb']),
                'icon' => $section['section']['icon'],
                'order' => $section['section']['order'],
                'rows' => $rows,
            ];
        }

        return $built;
    }

    /**
     * Páginas o widgets: un permiso cada uno, agrupados en una fila por
     * sección (y por «se muestra en …», p. ej. los widgets del escritorio).
     *
     * @param  array<string, array{section: array<string, mixed>, rows: array<string, array<string, mixed>>}>  $sections
     *
     * @param-out array<string, array{section: array<string, mixed>, rows: array<string, array<string, mixed>>}>  $sections
     *
     * @param  array<string, EntityLocator>  $locators
     * @param  array<string, array<string, mixed>>  $entities
     */
    private function addSingles(array &$sections, array $locators, array $entities, string $fqcnKey, string $type, string $panelMethod): void
    {
        foreach ($entities as $entity) {
            $class = $entity[$fqcnKey];
            $locator = $this->locatorFor($class, $locators, $panelMethod);
            $location = $locator->locate($class);
            $sectionKey = $location['section']['key'];
            $rowKey = $type . '|' . ($location['subgroup'] ?? '') . '|' . ($location['via'] ?? '') . '|' . ($location['title'] ?? '');
            $field = $type . '__' . substr(md5($sectionKey . '|' . $rowKey), 0, 12);

            $sections[$sectionKey] ??= ['section' => $location['section'], 'rows' => []];

            $row = $sections[$sectionKey]['rows'][$rowKey] ?? $this->row(
                field: $field,
                type: $type,
                label: $location['title'] ?? ($type === self::TYPE_PAGES
                    ? __('filament-shield::filament-shield.pages')
                    : __('filament-shield::filament-shield.widgets')),
                description: $this->describe($location),
                icon: $type === self::TYPE_PAGES ? 'heroicon-o-document' : 'heroicon-o-squares-2x2',
                options: [],
                // En el menú de usuario cada página es una opción del menú y va
                // en su orden; en el resto, páginas y widgets al final.
                order: $location['title'] !== null
                    ? $this->rowOrder($location, $location['title'], 0)
                    : [
                        $location['subgroup'] === null ? 0 : 1,
                        $location['subgroup'] ?? '',
                        $type === self::TYPE_PAGES ? PHP_INT_MAX - 1 : PHP_INT_MAX,
                        $location['via'] ?? '',
                    ],
            );

            foreach ($entity['permissions'] ?? [] as $key => $label) {
                $row['options'][$key] = (string) $label;
                $row['haystack'] .= ' ' . self::searchable([(string) $label, $locator->labelOf($class)]);
            }

            $sections[$sectionKey]['rows'][$rowKey] = $row;
        }
    }

    /**
     * @param  array<string, array{section: array<string, mixed>, rows: array<string, array<string, mixed>>}>  $sections
     *
     * @param-out array<string, array{section: array<string, mixed>, rows: array<string, array<string, mixed>>}>  $sections
     *
     * @param  array<string, EntityLocator>  $locators
     * @param  array<string, array{0: array<string, mixed>, 1: list<int|string>}>  $resourceRows
     */
    private function addCustomGroups(array &$sections, array $locators, array $resourceRows, bool $localized): void
    {
        foreach (FilamentShield::getCustomPermissionGroups($localized, asWritten: true) as $group) {
            if ($group['permissions'] === []) {
                continue;
            }

            $entity = $group['entity'];
            $label = $group['label'] ?? __('filament-shield::filament-shield.capitalsafi.other_permissions');

            if ($entity !== null) {
                [$location, $anchorOrder] = $resourceRows[$entity] ?? [$this->locatorFor($entity, $locators, 'getResources')->locate($entity), null];
                $section = $location['section'];
                $order = $anchorOrder !== null
                    ? [...$anchorOrder, 1, $label]
                    : $this->rowOrder($location, $label, 1);
                $via = __('filament-shield::filament-shield.capitalsafi.belongs_to', [
                    'entity' => $this->locatorFor($entity, $locators, 'getResources')->labelOf($entity),
                ]);
            } else {
                $section = [
                    'key' => 'custom',
                    'heading' => __('filament-shield::filament-shield.capitalsafi.additional'),
                    'breadcrumb' => [__('filament-shield::filament-shield.capitalsafi.additional')],
                    'icon' => 'heroicon-o-key',
                    'order' => [EntityLocator::ORDER_CUSTOM],
                ];
                $order = [$group['key'] === CustomPermissionGroups::UNGROUPED ? 1 : 0, $label];
                $via = null;
            }

            $row = $this->row(
                field: 'custom__' . $group['key'],
                type: self::TYPE_CUSTOM,
                label: $label,
                description: implode(' · ', array_filter([$group['description'], $via])) ?: null,
                icon: 'heroicon-o-key',
                options: $group['permissions'],
                order: $order,
                extraSearch: array_keys($group['permissions']),
            );

            $this->addRow($sections, $section, $row);
        }
    }

    /**
     * @param  array<string, array{section: array<string, mixed>, rows: array<string, array<string, mixed>>}>  $sections
     *
     * @param-out array<string, array{section: array<string, mixed>, rows: array<string, array<string, mixed>>}>  $sections
     *
     * @param  array<string, mixed>  $section
     * @param  Row  $row
     */
    private function addRow(array &$sections, array $section, array $row): void
    {
        $key = (string) $section['key'];

        $sections[$key] ??= ['section' => $section, 'rows' => []];
        $sections[$key]['rows'][$row['field']] = $row;
    }

    /**
     * @param  array<string, string>  $options
     * @param  list<int|string>  $order
     * @param  list<string>  $extraSearch
     * @return Row
     */
    private function row(string $field, string $type, string $label, ?string $description, string | BackedEnum | null $icon, array $options, array $order, array $extraSearch = []): array
    {
        return [
            'field' => $field,
            'type' => $type,
            'label' => $label,
            'description' => $description,
            'icon' => $icon,
            'options' => array_map(strval(...), $options),
            'haystack' => self::searchable([$label, $description ?? '', ...array_values($options), ...$extraSearch]),
            'order' => $order,
        ];
    }

    /**
     * @param  array<string, mixed>  $location
     */
    private function describe(array $location, ?string $suffix = null): ?string
    {
        $parts = array_filter([$location['subgroup'] ?? null, $location['via'] ?? null, $suffix]);

        return $parts === [] ? null : implode(' · ', $parts);
    }

    /**
     * Subgrupo → orden del menú → entidad junto a la que va → profundidad → etiqueta.
     *
     * @param  array<string, mixed>  $location
     * @return list<int|string>
     */
    private function rowOrder(array $location, string $label, int $depth): array
    {
        return [
            $location['subgroup'] === null ? 0 : 1,
            $location['subgroup'] ?? '',
            $location['sort'],
            $location['anchor'] ?? $label,
            $location['anchor'] === null ? $depth : 1,
            $label,
        ];
    }

    /**
     * @param  array<string, EntityLocator>  $locators
     */
    private function locatorFor(string $entity, array $locators, string $panelMethod): EntityLocator
    {
        foreach ($locators as $locator) {
            try {
                $registered = $locator->getPanel()->{$panelMethod}();
            } catch (Throwable) {
                continue;
            }

            foreach ($registered as $candidate) {
                $candidate = is_object($candidate) && property_exists($candidate, 'widget') ? $candidate->widget : $candidate;

                if ($candidate === $entity) {
                    return $locator;
                }
            }
        }

        return reset($locators);
    }

    /**
     * @return list<Panel>
     */
    private function panels(): array
    {
        $discovery = Utils::getConfig()->discovery;
        $discoverAll = (bool) ($discovery->discover_all_resources ?? false)
            || (bool) ($discovery->discover_all_pages ?? false)
            || (bool) ($discovery->discover_all_widgets ?? false);

        $current = Filament::getCurrentOrDefaultPanel();

        if (! $discoverAll) {
            return [$current];
        }

        $panels = array_values(Filament::getPanels());
        usort($panels, fn (Panel $a, Panel $b): int => ($b === $current) <=> ($a === $current));

        return $panels;
    }

    private function panelLabel(Panel $panel): string
    {
        $labels = $this->plugin()?->getPanelLabels() ?? [];

        return $labels[$panel->getId()] ?? Str::headline($panel->getId());
    }

    private function plugin(): ?FilamentShieldPlugin
    {
        try {
            return FilamentShieldPlugin::get();
        } catch (Throwable) {
            return null;
        }
    }
}

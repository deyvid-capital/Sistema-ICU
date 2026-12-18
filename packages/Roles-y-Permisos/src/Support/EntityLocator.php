<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Support;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Clusters\Cluster;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Support\Contracts\HasLabel;
use Filament\Widgets\WidgetConfiguration;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;
use ReflectionProperty;
use Throwable;
use UnitEnum;

/**
 * Dice dónde ve el usuario cada recurso, página o widget de un panel: en qué
 * grupo del menú lateral, en qué cluster, en el menú de usuario o en ninguna
 * parte (pantallas a las que se llega desde otras).
 *
 * Solo usa metadatos estáticos de Filament (clusters, grupos, orden, slugs), no
 * la visibilidad para el usuario actual: la ubicación de un permiso no puede
 * cambiar según quién esté editando el rol.
 *
 * Resultado de {@see locate()}:
 *  - `section`: la sección del formulario de roles donde va la entidad.
 *  - `subgroup`: subgrupo dentro de la sección (grupo de la sub-navegación de
 *    un cluster), o null.
 *  - `sort`: orden de la entidad dentro de su sección.
 *  - `via`: «Menú de usuario › Roles» o «Se usa desde Equipos», o null.
 *  - `title`: nombre con que aparece en el menú de usuario, o null.
 *  - `anchor`: etiqueta de la entidad junto a la que se muestra (pantallas
 *    ocultas declaradas con `entityParents()`), o null.
 *
 * @phpstan-type Section array{key: string, heading: string, breadcrumb: list<string>, icon: string|BackedEnum|null, order: list<int|string>}
 * @phpstan-type Location array{section: Section, subgroup: ?string, sort: int, via: ?string, anchor: ?string, title: ?string}
 */
final class EntityLocator
{
    public const int ORDER_SIDEBAR = 0;

    public const int ORDER_USER_MENU = 1;

    public const int ORDER_HIDDEN = 2;

    public const int ORDER_WIDGETS = 3;

    public const int ORDER_CUSTOM = 4;

    /** @var array<string, array{label: string, index: int}>|null */
    private ?array $userMenuPaths = null;

    /** @var array<string, array{label: string, index: int}|false> */
    private array $userMenuItemOf = [];

    /** @var array<string, Location> */
    private array $locations = [];

    /**
     * @param  array<class-string, class-string>  $parents  entidad oculta => entidad desde la que se usa
     */
    public function __construct(
        private readonly Panel $panel,
        private readonly array $parents = [],
        private readonly ?string $panelLabel = null,
    ) {}

    public function getPanel(): Panel
    {
        return $this->panel;
    }

    /**
     * @param  class-string|WidgetConfiguration  $entity
     * @return Location
     */
    public function locate(string | WidgetConfiguration $entity): array
    {
        $entity = $entity instanceof WidgetConfiguration ? $entity->widget : $entity;

        return $this->locations[$entity] ??= $this->resolve($entity, []);
    }

    /**
     * Etiqueta visible de una entidad tal como aparece en el menú.
     *
     * @param  class-string  $entity
     */
    public function labelOf(string $entity): string
    {
        try {
            return match (true) {
                is_subclass_of($entity, Resource::class), is_subclass_of($entity, Page::class) => self::text($entity::getNavigationLabel()),
                default => Str::headline(class_basename($entity)),
            };
        } catch (Throwable) {
            return Str::headline(class_basename($entity));
        }
    }

    /**
     * @param  class-string  $entity
     */
    public function iconOf(string $entity): string | BackedEnum | null
    {
        try {
            if (is_subclass_of($entity, Resource::class) || is_subclass_of($entity, Page::class)) {
                $icon = $entity::getNavigationIcon();

                return ($icon instanceof Htmlable) ? null : $icon;
            }
        } catch (Throwable) {
            // Sin ícono.
        }

        return null;
    }

    private static function normalizePath(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) ? '/' . trim($path, '/') : null;
    }

    private static function text(string | Htmlable | null $value): string
    {
        if ($value instanceof Htmlable) {
            return trim(strip_tags($value->toHtml()));
        }

        return (string) $value;
    }

    /**
     * @param  list<string>  $visited  evita ciclos en el mapa de padres
     * @return Location
     */
    private function resolve(string $entity, array $visited): array
    {
        if (isset($this->parents[$entity]) && ! in_array($entity, $visited, true)) {
            $parent = $this->parents[$entity];
            $location = $this->resolve($parent, [...$visited, $entity]);

            return [
                ...$location,
                'via' => __('filament-shield::filament-shield.capitalsafi.used_from', ['entity' => $this->labelOf($parent)]),
                'anchor' => $location['anchor'] ?? $this->labelOf($parent),
                'title' => null,
            ];
        }

        // Un cluster como «entidad» (p. ej. un grupo de permisos que pertenece
        // a todo el cluster): su propia sección, al final.
        if (is_subclass_of($entity, Cluster::class)) {
            return [
                'section' => $this->clusterSection($entity),
                'subgroup' => null,
                'sort' => PHP_INT_MAX - 1,
                'via' => null,
                'anchor' => null,
                'title' => null,
            ];
        }

        if (is_subclass_of($entity, Resource::class) || is_subclass_of($entity, Page::class)) {
            return $this->resolveNavigable($entity);
        }

        return $this->resolveWidget($entity);
    }

    /**
     * @param  class-string<resource>|class-string<Page>  $entity
     * @return Location
     */
    private function resolveNavigable(string $entity): array
    {
        $sort = $this->sortOf($entity);
        $cluster = $this->clusterOf($entity);

        if ($cluster !== null) {
            return [
                'section' => $this->clusterSection($cluster),
                'subgroup' => $this->groupOf($entity),
                'sort' => $sort,
                'via' => null,
                'anchor' => null,
                'title' => null,
            ];
        }

        $menuItem = $this->userMenuItemFor($entity);

        if ($menuItem !== null) {
            return [
                'section' => $this->section(
                    key: 'user-menu',
                    heading: __('filament-shield::filament-shield.capitalsafi.user_menu'),
                    breadcrumb: [__('filament-shield::filament-shield.capitalsafi.user_menu')],
                    icon: 'heroicon-o-user-circle',
                    order: [self::ORDER_USER_MENU, 0],
                ),
                'subgroup' => null,
                'sort' => $menuItem['index'],
                'via' => null,
                'anchor' => null,
                'title' => $menuItem['label'],
            ];
        }

        if (! $this->registersNavigation($entity)) {
            return [
                'section' => $this->hiddenSection(),
                'subgroup' => null,
                'sort' => $sort,
                'via' => null,
                'anchor' => null,
                'title' => null,
            ];
        }

        $group = $this->groupOf($entity);

        return [
            'section' => $group === null ? $this->sidebarSection() : $this->groupSection($group),
            'subgroup' => null,
            'sort' => $sort,
            'via' => null,
            'anchor' => null,
            'title' => null,
        ];
    }

    /**
     * Un widget va con el cluster en cuya carpeta vive o con el escritorio
     * (Dashboard) que lo muestra; si no, a la sección «Widgets».
     *
     * @return Location
     */
    private function resolveWidget(string $widget): array
    {
        foreach ($this->clusters() as $cluster) {
            if (Str::startsWith($widget, Str::beforeLast($cluster, '\\') . '\\')) {
                return [
                    'section' => $this->clusterSection($cluster),
                    'subgroup' => null,
                    'sort' => PHP_INT_MAX,
                    'via' => null,
                    'anchor' => null,
                    'title' => null,
                ];
            }
        }

        foreach ($this->panel->getPages() as $page) {
            if (! is_subclass_of($page, Dashboard::class) || ! in_array($widget, $this->widgetsOfDashboard($page), true)) {
                continue;
            }

            $location = $this->resolveNavigable($page);

            return [
                ...$location,
                'sort' => PHP_INT_MAX,
                'via' => __('filament-shield::filament-shield.capitalsafi.shown_in', ['entity' => $this->labelOf($page)]),
                'anchor' => null,
                'title' => null,
            ];
        }

        return [
            'section' => $this->section(
                key: 'widgets',
                heading: __('filament-shield::filament-shield.widgets'),
                breadcrumb: [__('filament-shield::filament-shield.widgets')],
                icon: 'heroicon-o-squares-2x2',
                order: [self::ORDER_WIDGETS],
            ),
            'subgroup' => null,
            'sort' => 0,
            'via' => null,
            'anchor' => null,
            'title' => null,
        ];
    }

    /**
     * @param  class-string<Cluster>  $cluster
     * @return Section
     */
    private function clusterSection(string $cluster): array
    {
        $label = $this->labelOf($cluster);
        $icon = $this->iconOf($cluster);
        $menuItem = $this->userMenuItemForCluster($cluster);

        if ($menuItem !== null) {
            return $this->section(
                key: 'cluster:' . $cluster,
                heading: $menuItem['label'],
                breadcrumb: [__('filament-shield::filament-shield.capitalsafi.user_menu'), $menuItem['label']],
                icon: $icon,
                order: [self::ORDER_USER_MENU, 1, $menuItem['index'], $label],
            );
        }

        if (! $this->registersNavigation($cluster)) {
            return $this->section(
                key: 'cluster:' . $cluster,
                heading: $label,
                breadcrumb: [__('filament-shield::filament-shield.capitalsafi.hidden'), $label],
                icon: $icon,
                order: [self::ORDER_HIDDEN, 1, $this->sortOf($cluster), $label],
            );
        }

        $group = $this->groupOf($cluster);

        return $this->section(
            key: 'cluster:' . $cluster,
            heading: $label,
            breadcrumb: array_values(array_filter([__('filament-shield::filament-shield.capitalsafi.sidebar'), $group, $label])),
            icon: $icon,
            order: [self::ORDER_SIDEBAR, $this->groupIndex($group), $this->sortOf($cluster), $label],
        );
    }

    /**
     * @return Section
     */
    private function groupSection(string $group): array
    {
        $registered = $this->registeredGroup($group);

        return $this->section(
            key: 'group:' . $group,
            heading: $group,
            breadcrumb: [__('filament-shield::filament-shield.capitalsafi.sidebar'), $group],
            icon: ($icon = $registered?->getIcon()) instanceof Htmlable ? null : $icon,
            order: [self::ORDER_SIDEBAR, $this->groupIndex($group), PHP_INT_MIN, $group],
        );
    }

    /**
     * @return Section
     */
    private function sidebarSection(): array
    {
        return $this->section(
            key: 'sidebar',
            heading: __('filament-shield::filament-shield.capitalsafi.sidebar'),
            breadcrumb: [__('filament-shield::filament-shield.capitalsafi.sidebar')],
            icon: 'heroicon-o-bars-3',
            order: [self::ORDER_SIDEBAR, -1, PHP_INT_MIN, ''],
        );
    }

    /**
     * @return Section
     */
    private function hiddenSection(): array
    {
        return $this->section(
            key: 'hidden',
            heading: __('filament-shield::filament-shield.capitalsafi.hidden'),
            breadcrumb: [__('filament-shield::filament-shield.capitalsafi.hidden')],
            icon: 'heroicon-o-eye-slash',
            order: [self::ORDER_HIDDEN, 0],
        );
    }

    /**
     * @param  list<string>  $breadcrumb
     * @param  list<int|string>  $order
     * @return Section
     */
    private function section(string $key, string $heading, array $breadcrumb, string | BackedEnum | null $icon, array $order): array
    {
        if ($this->panelLabel !== null) {
            array_unshift($breadcrumb, $this->panelLabel);
        }

        return [
            'key' => $this->panel->getId() . '|' . $key,
            'heading' => $heading,
            'breadcrumb' => $breadcrumb,
            'icon' => $icon,
            'order' => $order,
        ];
    }

    /**
     * @return array{label: string, index: int}|null
     */
    private function userMenuItemFor(string $entity): ?array
    {
        if (array_key_exists($entity, $this->userMenuItemOf)) {
            return $this->userMenuItemOf[$entity] ?: null;
        }

        $path = $this->pathOf($entity);
        $item = $path === null ? null : ($this->userMenuPaths()[$path] ?? null);

        $this->userMenuItemOf[$entity] = $item ?? false;

        return $item;
    }

    /**
     * Un cluster está en el menú de usuario si el menú apunta a él o a
     * cualquiera de sus recursos o páginas (p. ej. «Configuraciones» abre la
     * primera página de Configuración que el usuario puede ver).
     *
     * @param  class-string<Cluster>  $cluster
     * @return array{label: string, index: int}|null
     */
    private function userMenuItemForCluster(string $cluster): ?array
    {
        $found = $this->userMenuItemFor($cluster);

        foreach ([...$this->panel->getResources(), ...$this->panel->getPages()] as $entity) {
            if ($found !== null) {
                break;
            }

            if ($this->clusterOf($entity) === $cluster) {
                $found = $this->userMenuItemFor($entity);
            }
        }

        return $found;
    }

    /**
     * Ruta (sin dominio) de cada elemento del menú de usuario.
     *
     * Se leen todos los elementos, también los que el usuario actual no ve:
     * la ubicación no depende de quién edite el rol.
     *
     * @return array<string, array{label: string, index: int}>
     */
    private function userMenuPaths(): array
    {
        if ($this->userMenuPaths !== null) {
            return $this->userMenuPaths;
        }

        $paths = [];
        $index = 0;

        foreach ($this->panel->getUserMenuItemGroups() as $group) {
            foreach ($group as $item) {
                if (! $item instanceof Action) {
                    continue;
                }

                try {
                    $url = $item->getUrl();
                    $label = self::text($item->getLabel());
                } catch (Throwable) {
                    continue;
                }

                $path = is_string($url) ? self::normalizePath($url) : null;

                if ($path !== null && ! isset($paths[$path])) {
                    $paths[$path] = ['label' => $label, 'index' => $index++];
                }
            }
        }

        return $this->userMenuPaths = $paths;
    }

    private function pathOf(string $entity): ?string
    {
        try {
            $url = match (true) {
                is_subclass_of($entity, Resource::class) => $entity::hasPage('index')
                    ? $entity::getUrl('index', panel: $this->panel->getId())
                    : null,
                is_subclass_of($entity, Page::class) => $entity::getUrl(panel: $this->panel->getId()),
                default => null,
            };
        } catch (Throwable) {
            return null;
        }

        return $url === null ? null : self::normalizePath($url);
    }

    /**
     * @return class-string<Cluster>|null
     */
    private function clusterOf(string $entity): ?string
    {
        try {
            $cluster = $entity::getCluster();
        } catch (Throwable) {
            return null;
        }

        return filled($cluster) && is_subclass_of($cluster, Cluster::class) ? $cluster : null;
    }

    /**
     * @return list<class-string<Cluster>>
     */
    private function clusters(): array
    {
        return array_values(array_filter(
            $this->panel->getPages(),
            fn (string $page): bool => is_subclass_of($page, Cluster::class),
        ));
    }

    /**
     * Lee la propiedad estática en lugar de llamar a `shouldRegisterNavigation()`:
     * en un cluster ese método depende de lo que puede ver el usuario actual.
     */
    private function registersNavigation(string $entity): bool
    {
        try {
            $property = new ReflectionProperty($entity, 'shouldRegisterNavigation');

            return (bool) $property->getValue();
        } catch (Throwable) {
            return true;
        }
    }

    private function groupOf(string $entity): ?string
    {
        try {
            $group = $entity::getNavigationGroup();
        } catch (Throwable) {
            return null;
        }

        return match (true) {
            $group === null => null,
            $group instanceof HasLabel => self::text($group->getLabel()),
            $group instanceof UnitEnum => Str::headline($group->name),
            default => self::text($group),
        };
    }

    private function sortOf(string $entity): int
    {
        try {
            return (int) ($entity::getNavigationSort() ?? 0);
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * Posición del grupo en `->navigationGroups()` del panel; los grupos no
     * registrados van después, como en el menú de Filament.
     */
    private function groupIndex(?string $group): int
    {
        if ($group === null) {
            return -1;
        }

        $index = 0;

        foreach ($this->panel->getNavigationGroups() as $key => $registered) {
            $label = $registered instanceof NavigationGroup ? self::text($registered->getLabel() ?? '') : (string) $registered;

            if ($label === $group || $key === $group) {
                return $index;
            }

            $index++;
        }

        return 1000;
    }

    private function registeredGroup(string $group): ?NavigationGroup
    {
        foreach ($this->panel->getNavigationGroups() as $registered) {
            if ($registered instanceof NavigationGroup && self::text($registered->getLabel() ?? '') === $group) {
                return $registered;
            }
        }

        return null;
    }

    /**
     * @param  class-string<Dashboard>  $page
     * @return list<string>
     */
    private function widgetsOfDashboard(string $page): array
    {
        try {
            $widgets = app($page)->getWidgets();
        } catch (Throwable) {
            return [];
        }

        return array_values(array_map(
            fn (string | WidgetConfiguration $widget): string => $widget instanceof WidgetConfiguration ? $widget->widget : $widget,
            $widgets,
        ));
    }
}

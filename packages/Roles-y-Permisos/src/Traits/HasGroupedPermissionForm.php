<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Traits;

use CapitalSafi\Shield\Support\PermissionCatalog;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;

/**
 * Formulario de permisos agrupado por ubicación (Capital SAFI).
 *
 * Rendimiento:
 *  - El catálogo se arma una vez por request ({@see PermissionCatalog}).
 *  - Hidratar cuesta una consulta por rol, no una por permiso.
 *  - Las casillas no son `live()`: marcar no hace peticiones al servidor. Los
 *    contadores de cada sección se calculan en el navegador con Alpine.
 *  - Solo los filtros y los botones «Marcar / Quitar» hablan con el servidor.
 *
 * Seguridad: el guardado solo acepta los permisos del catálogo
 * ({@see PermissionCatalog::permissionNamesFromState()}).
 */
trait HasGroupedPermissionForm
{
    public const string FILTER_SEARCH = 'shield_search';

    public const string FILTER_SECTION = 'shield_section';

    public const string FILTER_ESTADO = 'shield_estado';

    public static function permissionCatalog(): PermissionCatalog
    {
        return app(PermissionCatalog::class);
    }

    public static function getGroupedPermissionsFormComponent(): Component
    {
        return Group::make([
            static::getGroupedPermissionsToolbar(),
            ...static::getGroupedPermissionSections(),
        ])
            ->key('shield-grouped-permissions')
            ->columnSpanFull();
    }

    /**
     * Buscador, filtros, contador total y «Marcar todo / Quitar todo».
     *
     * Los filtros son campos de interfaz: `dehydrated(false)` evita que su
     * valor llegue al guardado.
     */
    public static function getGroupedPermissionsToolbar(): Component
    {
        $catalog = static::permissionCatalog();
        $allFields = array_keys($catalog->fields());

        return Section::make(__('filament-shield::filament-shield.capitalsafi.permissions'))
            ->description(__('filament-shield::filament-shield.capitalsafi.permissions_help'))
            ->icon(Heroicon::OutlinedShieldCheck)
            ->compact()
            ->key('shield-toolbar')
            ->afterHeader([
                static::counter($allFields, $catalog->permissionCount(), __('filament-shield::filament-shield.capitalsafi.assigned')),
                Actions::make([
                    Action::make('shieldSelectAll')
                        ->label(__('filament-shield::filament-shield.capitalsafi.select_all'))
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('primary')
                        ->size('sm')
                        ->hidden(fn (mixed $livewire): bool => $livewire instanceof ViewRecord)
                        ->action(function (Set $set): void {
                            foreach (static::permissionCatalog()->fields() as $field => $permissions) {
                                $set($field, $permissions);
                            }
                        }),
                    Action::make('shieldDeselectAll')
                        ->label(__('filament-shield::filament-shield.capitalsafi.deselect_all'))
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('gray')
                        ->size('sm')
                        ->hidden(fn (mixed $livewire): bool => $livewire instanceof ViewRecord)
                        ->action(function (Set $set): void {
                            foreach (array_keys(static::permissionCatalog()->fields()) as $field) {
                                $set($field, []);
                            }
                        }),
                ])->key('shield-toolbar-actions'),
            ])
            ->columns(['default' => 1, 'lg' => 3])
            ->schema([
                TextInput::make(static::FILTER_SEARCH)
                    ->label(__('filament-shield::filament-shield.capitalsafi.search'))
                    ->placeholder(__('filament-shield::filament-shield.capitalsafi.search_placeholder'))
                    ->prefixIcon(Heroicon::MagnifyingGlass)
                    ->live(debounce: 400)
                    ->dehydrated(false),
                Select::make(static::FILTER_SECTION)
                    ->label(__('filament-shield::filament-shield.capitalsafi.location'))
                    ->placeholder(__('filament-shield::filament-shield.capitalsafi.all_locations'))
                    ->options(fn (): array => static::permissionCatalog()->sectionOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->dehydrated(false),
                Select::make(static::FILTER_ESTADO)
                    ->label(__('filament-shield::filament-shield.capitalsafi.status'))
                    ->placeholder(__('filament-shield::filament-shield.capitalsafi.all_statuses'))
                    ->options([
                        'con_permisos' => __('filament-shield::filament-shield.capitalsafi.with_permissions'),
                        'sin_permisos' => __('filament-shield::filament-shield.capitalsafi.without_permissions'),
                    ])
                    ->native(false)
                    ->live()
                    ->dehydrated(false),
            ]);
    }

    /**
     * Una sección por ubicación, con una fila por recurso / páginas / widgets /
     * grupo de permisos personalizados.
     *
     * `dehydratedWhenHidden()` en secciones y filas: lo que un filtro oculta
     * no debe borrarse del rol al guardar.
     *
     * @return list<Component>
     */
    public static function getGroupedPermissionSections(): array
    {
        $components = [];

        foreach (static::permissionCatalog()->sections() as $section) {
            $key = substr(md5($section['key']), 0, 12);
            $fields = array_column($section['rows'], 'field');
            $total = array_sum(array_map(fn (array $row): int => count($row['options']), $section['rows']));

            $components[] = Section::make($section['heading'])
                // «Menú lateral › Equipos › Asignación»; no se repite si es igual al título.
                ->description($section['description'] !== $section['heading'] ? $section['description'] : null)
                ->icon($section['icon'])
                ->key('shield-section-' . $key)
                ->collapsible()
                ->compact()
                ->afterHeader([
                    static::counter($fields, $total),
                    Actions::make([
                        Action::make('shieldSelectSection' . $key)
                            ->label(__('filament-shield::filament-shield.capitalsafi.select_section'))
                            ->link()
                            ->size('sm')
                            ->hidden(fn (mixed $livewire): bool => $livewire instanceof ViewRecord)
                            ->action(function (Set $set) use ($section): void {
                                foreach ($section['rows'] as $row) {
                                    $set($row['field'], array_keys($row['options']));
                                }
                            }),
                        Action::make('shieldDeselectSection' . $key)
                            ->label(__('filament-shield::filament-shield.capitalsafi.deselect_section'))
                            ->link()
                            ->color('gray')
                            ->size('sm')
                            ->hidden(fn (mixed $livewire): bool => $livewire instanceof ViewRecord)
                            ->action(function (Set $set) use ($section): void {
                                foreach ($section['rows'] as $row) {
                                    $set($row['field'], []);
                                }
                            }),
                    ])->key('shield-section-actions-' . $key),
                ])
                ->schema(array_map(
                    fn (array $row): Component => static::getGroupedPermissionRow($row),
                    $section['rows'],
                ))
                ->columns(static::shield()->getGridColumns())
                ->columnSpanFull()
                ->dehydratedWhenHidden()
                ->visible(function (Get $get, ?Model $record) use ($section): bool {
                    $filter = $get(static::FILTER_SECTION);

                    if (filled($filter) && $filter !== $section['key']) {
                        return false;
                    }

                    foreach ($section['rows'] as $row) {
                        if (static::permissionCatalog()->rowMatches($row, $get(static::FILTER_SEARCH), $get(static::FILTER_ESTADO), $record)) {
                            return true;
                        }
                    }

                    return false;
                });
        }

        return $components;
    }

    /**
     * @param  array{field: string, type: string, label: string, description: ?string, icon: mixed, options: array<string, string>, haystack: string, order: list<int|string>}  $row
     */
    public static function getGroupedPermissionRow(array $row): Component
    {
        return Section::make($row['label'])
            ->description($row['description'])
            ->icon($row['icon'])
            ->key('shield-row-' . $row['field'])
            ->compact()
            ->secondary()
            ->schema([
                CheckboxList::make($row['field'])
                    ->hiddenLabel()
                    ->options($row['options'])
                    ->afterStateHydrated(function (CheckboxList $component, string $operation, ?Model $record) use ($row): void {
                        if (! in_array($operation, ['edit', 'view'], true) || ! $record instanceof Model) {
                            return;
                        }

                        $component->state(array_keys(array_intersect_key(
                            $row['options'],
                            static::permissionCatalog()->grantedNames($record),
                        )));
                    })
                    ->bulkToggleable()
                    ->gridDirection('row')
                    ->columns($row['type'] === 'resource'
                        ? static::shield()->getResourceCheckboxListColumns()
                        : static::shield()->getCheckboxListColumns())
                    ->dehydratedWhenHidden(),
            ])
            ->columnSpan($row['type'] === 'resource' ? static::shield()->getSectionColumnSpan() : 'full')
            ->dehydratedWhenHidden()
            ->visible(fn (Get $get, ?Model $record): bool => static::permissionCatalog()->rowMatches(
                $row,
                $get(static::FILTER_SEARCH),
                $get(static::FILTER_ESTADO),
                $record,
            ));
    }

    /**
     * «12 / 40»: casillas marcadas en los campos dados. Se calcula en el
     * navegador leyendo el state de Livewire, así que se actualiza al marcar
     * sin pedir nada al servidor.
     *
     * @param  list<string>  $fields
     */
    protected static function counter(array $fields, int $total, ?string $suffix = null): Html
    {
        $expression = 'fields.reduce((n, f) => n + (Array.isArray($wire.data?.[f]) ? $wire.data[f].length : 0), 0)';

        return Html::make(new HtmlString(sprintf(
            '<span x-data="{ fields: %s }" class="fi-badge fi-color fi-color-primary fi-size-sm" style="white-space: nowrap; font-variant-numeric: tabular-nums;">'
            . '<span x-text="%s">0</span>&nbsp;/&nbsp;%d%s</span>',
            e(Js::from($fields)->toHtml()),
            e($expression),
            $total,
            $suffix === null ? '' : '&nbsp;' . e($suffix),
        )));
    }
}

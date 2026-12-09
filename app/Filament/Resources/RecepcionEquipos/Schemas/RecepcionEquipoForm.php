<?php

namespace App\Filament\Resources\RecepcionEquipos\Schemas;

use App\Enums\AccesorioEquipo;
use App\Filament\Forms\Selectores;
use App\Filament\Resources\Concerns\CamposDeAsignacion;
use App\Filament\Resources\Concerns\ConfiguresFormularioEquipoNumeroField;
use App\Models\AsignacionEquipo;
use App\Models\RecepcionEquipo;
use App\Services\Asignaciones\AsignacionesEquipo;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Recepción de un equipo: se elige una entrega pendiente y, al guardar, la
 * asignación se cierra con la fecha de recepción.
 */
class RecepcionEquipoForm
{
    use ConfiguresFormularioEquipoNumeroField;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Formulario de recepción')
                    ->description('Al guardar, el equipo vuelve al inventario desde la fecha de recepción.')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Selectores::asignacionEquipo(
                                    modifyQueryUsing: fn (Builder $query, ?Model $record): Builder => $record === null
                                        ? $query->whereNull('fecha_fin')
                                        : $query,
                                )
                                    ->label('Entrega pendiente')
                                    ->helperText(fn (?Model $record): ?string => $record === null
                                        ? 'Solo se listan entregas sin recepción. Busca por service tag o usuario.'
                                        : null)
                                    ->required()
                                    ->disabledOn('edit')
                                    ->live()
                                    ->afterStateUpdated(fn (Set $set, mixed $state) => $set(
                                        'accesorios',
                                        static::accesoriosEntregados($state),
                                    ))
                                    ->columnSpanFull(),
                                static::formularioEquipoNumeroField(RecepcionEquipo::class, 'recepciones_equipos'),
                                CamposDeAsignacion::fechaRecepcion(
                                    AsignacionesEquipo::class,
                                    AsignacionEquipo::class,
                                    static::syncFormularioEquipoNumeroOnFechaChange(RecepcionEquipo::class),
                                ),
                                CheckboxList::make('accesorios')
                                    ->label('Accesorios devueltos')
                                    ->options(fn (Get $get, ?RecepcionEquipo $record): array => collect(static::accesoriosEntregados($record?->asignacion_id ?? $get('asignacion_id')))
                                        ->mapWithKeys(fn (string $valor): array => [$valor => AccesorioEquipo::from($valor)->getLabel()])
                                        ->all())
                                    ->default([])
                                    ->columns(3)
                                    ->live()
                                    ->helperText(function (Get $get, ?RecepcionEquipo $record): ?string {
                                        $entregados = static::accesoriosEntregados($record?->asignacion_id ?? $get('asignacion_id'));

                                        if ($entregados === []) {
                                            return 'La entrega no incluyó accesorios.';
                                        }

                                        $faltan = array_diff($entregados, (array) ($get('accesorios') ?? []));

                                        return $faltan === []
                                            ? 'Marca los accesorios que el usuario devuelve.'
                                            : 'Atención: no se devuelven '.collect($faltan)->map(fn (string $v): string => AccesorioEquipo::from($v)->getLabel())->implode(', ').'. Anótalo en observaciones.';
                                    })
                                    ->columnSpanFull(),
                                Textarea::make('observaciones')
                                    ->label('Observaciones')
                                    ->nullable()
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    /**
     * @return list<string>
     */
    protected static function accesoriosEntregados(mixed $asignacionId): array
    {
        if (blank($asignacionId)) {
            return [];
        }

        return AsignacionEquipo::query()->find($asignacionId)?->entrega?->accesorios ?? [];
    }
}

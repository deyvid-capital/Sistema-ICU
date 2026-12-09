<?php

namespace App\Filament\Resources\EntregaCelulars\Schemas;

use App\Filament\Forms\Selectores;
use App\Filament\Resources\Concerns\CamposDeAsignacion;
use App\Filament\Resources\Concerns\ConfiguresFormularioEquipoNumeroField;
use App\Models\EntregaCelular;
use App\Services\Asignaciones\AsignacionesCelular;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Entrega de un celular: un solo formulario que abre la asignación.
 * El celular y el usuario se eligen al crear y ya no se cambian.
 */
class EntregaCelularForm
{
    use ConfiguresFormularioEquipoNumeroField;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Formulario de entrega')
                    ->description('Al guardar, el celular queda asignado al usuario desde la fecha de entrega.')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                CamposDeAsignacion::usuario(AsignacionesCelular::class),
                                Selectores::celular(
                                    modifyQueryUsing: fn (Builder $query, ?Model $record): Builder => $record === null
                                        ? $query->whereDoesntHave('asignacionActiva')
                                        : $query,
                                )
                                    ->required()
                                    ->helperText(fn (?Model $record): ?string => $record === null
                                        ? 'Solo se listan celulares sin entregar. Busca por marca, modelo o IMEI.'
                                        : null)
                                    ->disabledOn('edit')
                                    ->dehydrated(fn (?Model $record): bool => $record === null)
                                    ->live()
                                    ->rule(
                                        fn (): Closure => CamposDeAsignacion::regla(fn (mixed $valor): ?string => app(AsignacionesCelular::class)->errorDispositivo($valor)),
                                        fn (?Model $record): bool => $record === null,
                                    ),
                                static::formularioEquipoNumeroField(EntregaCelular::class, 'entregas_celulares'),
                                CamposDeAsignacion::fechaEntrega(
                                    AsignacionesCelular::class,
                                    static::syncFormularioEquipoNumeroOnFechaChange(EntregaCelular::class),
                                ),
                                Textarea::make('observaciones')
                                    ->label('Observaciones')
                                    ->rows(3)
                                    ->columnSpanFull(),
                                Textarea::make('nota')
                                    ->label('Nota')
                                    ->rows(3)
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}

<?php

namespace App\Filament\Resources\RecepcionCelulars\Schemas;

use App\Filament\Forms\Selectores;
use App\Filament\Resources\Concerns\CamposDeAsignacion;
use App\Filament\Resources\Concerns\ConfiguresFormularioEquipoNumeroField;
use App\Models\AsigCelular;
use App\Models\RecepcionCelular;
use App\Services\Asignaciones\AsignacionesCelular;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Recepción de un celular: se elige una entrega pendiente y, al guardar, la
 * asignación se cierra con la fecha de recepción.
 */
class RecepcionCelularForm
{
    use ConfiguresFormularioEquipoNumeroField;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Formulario de recepción')
                    ->description('Al guardar, el celular queda libre desde la fecha de recepción.')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Selectores::asignacionCelular(
                                    modifyQueryUsing: fn (Builder $query, ?Model $record): Builder => $record === null
                                        ? $query->whereNull('fecha_fin')
                                        : $query,
                                )
                                    ->label('Entrega pendiente')
                                    ->helperText(fn (?Model $record): ?string => $record === null
                                        ? 'Solo se listan entregas sin recepción.'
                                        : null)
                                    ->required()
                                    ->disabledOn('edit')
                                    ->live()
                                    ->columnSpanFull(),
                                static::formularioEquipoNumeroField(RecepcionCelular::class, 'recepciones_celulares'),
                                CamposDeAsignacion::fechaRecepcion(
                                    AsignacionesCelular::class,
                                    AsigCelular::class,
                                    static::syncFormularioEquipoNumeroOnFechaChange(RecepcionCelular::class),
                                ),
                                Textarea::make('nota')
                                    ->label('Observaciones')
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}

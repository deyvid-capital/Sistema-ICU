<?php

namespace App\Filament\Resources\RecepcionCelulars\Schemas;

use App\Filament\Forms\Selectores;
use App\Filament\Resources\Concerns\ConfiguresFormularioEquipoNumeroField;
use App\Models\RecepcionCelular;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class RecepcionCelularForm
{
    use ConfiguresFormularioEquipoNumeroField;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Formulario de recepción')
                    ->description('Registra la recepción de un celular asociada a una asignación.')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Selectores::asignacionCelular()
                                    ->required()
                                    ->unique(
                                        table: 'recepciones_celulares',
                                        column: 'asignacion_cel_id',
                                        ignoreRecord: true,
                                    )
                                    ->columnSpanFull(),
                                static::formularioEquipoNumeroField(RecepcionCelular::class, 'recepciones_celulares'),
                                DatePicker::make('fecha')
                                    ->label('Fecha')
                                    ->default(now())
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(
                                        static::syncFormularioEquipoNumeroOnFechaChange(RecepcionCelular::class),
                                    ),
                                Textarea::make('nota')
                                    ->label('Nota')
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}

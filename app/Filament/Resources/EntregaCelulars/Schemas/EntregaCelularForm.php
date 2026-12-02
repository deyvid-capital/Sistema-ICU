<?php

namespace App\Filament\Resources\EntregaCelulars\Schemas;

use App\Filament\Forms\Selectores;
use App\Filament\Resources\Concerns\ConfiguresFormularioEquipoNumeroField;
use App\Models\EntregaCelular;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class EntregaCelularForm
{
    use ConfiguresFormularioEquipoNumeroField;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Formulario de entrega')
                    ->description('Registra la entrega de un celular asociada a una asignación activa.')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Selectores::asignacionCelular()
                                    ->required()
                                    ->unique(
                                        table: 'entregas_celulares',
                                        column: 'asignacion_cel_id',
                                        ignoreRecord: true,
                                    )
                                    ->columnSpanFull(),
                                static::formularioEquipoNumeroField(EntregaCelular::class, 'entregas_celulares'),
                                DatePicker::make('fecha')
                                    ->label('Fecha')
                                    ->default(now())
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(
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

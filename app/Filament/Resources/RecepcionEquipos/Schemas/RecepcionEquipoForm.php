<?php

namespace App\Filament\Resources\RecepcionEquipos\Schemas;

use App\Filament\Forms\Selectores;
use App\Filament\Resources\Concerns\ConfiguresFormularioEquipoNumeroField;
use App\Models\AsignacionEquipo;
use App\Models\RecepcionEquipo;
use App\Rules\NotTrashed;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rules\Unique;

class RecepcionEquipoForm
{
    use ConfiguresFormularioEquipoNumeroField;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Formulario de recepción')
                    ->description('Registra la recepción de un equipo asociada a una asignación.')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Selectores::asignacionEquipo()
                                    ->required()
                                    ->rule(new NotTrashed(AsignacionEquipo::class))
                                    ->unique(
                                        table: 'recepciones_equipos',
                                        column: 'asignacion_id',
                                        ignoreRecord: true,
                                        modifyRuleUsing: fn (Unique $rule): Unique => $rule->whereNull('deleted_at'),
                                    )
                                    ->columnSpanFull(),
                                static::formularioEquipoNumeroField(RecepcionEquipo::class, 'recepciones_equipos'),
                                DatePicker::make('fecha')
                                    ->label('Fecha')
                                    ->default(now())
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(
                                        static::syncFormularioEquipoNumeroOnFechaChange(RecepcionEquipo::class),
                                    ),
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
}

<?php

namespace App\Filament\Resources\Fondos\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FondoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del fondo')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('codigo')
                                    ->label('Abreviatura del fondo')
                                    ->required()
                                    ->maxLength(20)
                                    ->unique(ignoreRecord: true)
                                    ->placeholder('Ej: FC')
                                    ->extraInputAttributes([
                                        'oninvalid' => "this.setCustomValidity('La abreviatura del fondo es requerida.')",
                                        'oninput' => "this.setCustomValidity('')",
                                    ]),
                                TextInput::make('nombre_completo')
                                    ->label('Nombre del fondo')
                                    ->required()
                                    ->maxLength(200)
                                    ->placeholder('Ej: Fondo de Caja')
                                    ->extraInputAttributes([
                                        'oninvalid' => "this.setCustomValidity('El nombre del fondo es requerido.')",
                                        'oninput' => "this.setCustomValidity('')",
                                    ]),
                            ]),
                        Textarea::make('descripcion')
                            ->label('Descripción')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}

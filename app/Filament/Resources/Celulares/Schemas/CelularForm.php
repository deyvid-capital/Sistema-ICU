<?php

namespace App\Filament\Resources\Celulares\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class CelularForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del celular')
                    ->description('Información del equipo celular. El identificador interno se genera solo.')
                    ->icon(Heroicon::OutlinedDevicePhoneMobile)
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('marca')
                                ->label('Marca')
                                ->required()
                                ->placeholder('Ej: Samsung')
                                ->extraInputAttributes([
                                    'oninvalid' => "this.setCustomValidity('La marca es requerida.')",
                                    'oninput' => "this.setCustomValidity('')",
                                ])
                                ->maxLength(100),
                            TextInput::make('modelo')
                                ->label('Modelo')
                                ->required()
                                ->placeholder('Ej: Galaxy S21')
                                ->extraInputAttributes([
                                    'oninvalid' => "this.setCustomValidity('El modelo es requerido.')",
                                    'oninput' => "this.setCustomValidity('')",
                                ])
                                ->maxLength(100),
                            TextInput::make('imei')
                                ->label('IMEI')
                                ->required()
                                ->placeholder('Ej: 123456789012345')
                                ->maxLength(100)
                                ->helperText('Si tiene dos (dual SIM), sepáralos con «/». Lo ves marcando *#06#.')
                                ->columnSpanFull()
                                ->extraInputAttributes([
                                    'oninvalid' => "this.setCustomValidity('El IMEI es requerido.')",
                                    'oninput' => "this.setCustomValidity('')",
                                ]),
                            DatePicker::make('fecha_compra')
                                ->icon(Heroicon::OutlinedCalendar)
                                ->label('Fecha de compra'),
                            TextInput::make('precio')
                                ->label('Precio')
                                ->suffixIcon(Heroicon::OutlinedCurrencyDollar)
                                ->numeric(),
                            TextInput::make('procesador')
                                ->label('Procesador')
                                ->required()
                                ->placeholder('Ej: Qualcomm Snapdragon 888')
                                ->maxLength(100)
                                ->extraInputAttributes([
                                    'oninvalid' => "this.setCustomValidity('El procesador es requerido.')",
                                    'oninput' => "this.setCustomValidity('')",
                                ]),
                            TextInput::make('disco')
                                ->label('Disco')
                                ->maxLength(50)
                                ->required()
                                ->placeholder('Ej: 128 GB')
                                ->extraInputAttributes([
                                    'oninvalid' => "this.setCustomValidity('El disco es requerido.')",
                                    'oninput' => "this.setCustomValidity('')",
                                ]),
                            TextInput::make('ram')
                                ->label('RAM')
                                ->placeholder('Ej: 8 GB')
                                ->maxLength(50)
                                ->required()
                                ->extraInputAttributes([
                                    'oninvalid' => "this.setCustomValidity('El RAM es requerido.')",
                                    'oninput' => "this.setCustomValidity('')",
                                ]),
                            TextInput::make('bateria')
                                ->label('Batería')
                                ->maxLength(50)
                                ->required()
                                ->placeholder('Ej: 4000 mAh')
                                ->extraInputAttributes([
                                    'oninvalid' => "this.setCustomValidity('La batería es requerida.')",
                                    'oninput' => "this.setCustomValidity('')",
                                ]),
                            TextInput::make('color')
                                ->label('Color')
                                ->maxLength(50),
                        ]),
                    ]),
            ]);
    }
}

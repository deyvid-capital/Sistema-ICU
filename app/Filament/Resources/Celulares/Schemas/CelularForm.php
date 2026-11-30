<?php

namespace App\Filament\Resources\Celulares\Schemas;

use App\Models\Celular;
use App\Rules\ImeisValidos;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TagsInput;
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
                                ->maxLength(100),
                            TextInput::make('modelo')
                                ->label('Modelo')
                                ->maxLength(100),
                            TagsInput::make('imeis')
                                ->label('IMEI')
                                ->placeholder('Escribe el IMEI y presiona Enter')
                                ->helperText('Hasta 2 IMEI (dual SIM), de 15 dígitos cada uno. Lo ves marcando *#06#.')
                                ->splitKeys(['Tab', ',', ' '])
                                ->reorderable(false)
                                ->rules(fn (?Celular $record): array => ['array', new ImeisValidos($record)])
                                ->columnSpanFull(),
                            DatePicker::make('fecha_compra')
                                ->label('Fecha de compra'),
                            TextInput::make('precio')
                                ->label('Precio')
                                ->numeric(),
                            TextInput::make('procesador')
                                ->label('Procesador')
                                ->maxLength(100),
                            TextInput::make('disco')
                                ->label('Disco')
                                ->maxLength(50),
                            TextInput::make('ram')
                                ->label('RAM')
                                ->maxLength(50),
                            TextInput::make('bateria')
                                ->label('Batería')
                                ->maxLength(50),
                            TextInput::make('color')
                                ->label('Color')
                                ->maxLength(50),
                        ]),
                    ]),
            ]);
    }
}

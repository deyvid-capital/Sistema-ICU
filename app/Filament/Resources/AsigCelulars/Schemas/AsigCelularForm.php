<?php

namespace App\Filament\Resources\AsigCelulars\Schemas;

use App\Filament\Forms\Selectores;
use App\Models\AsigCelular;
use App\Models\User;
use App\Rules\CelularDisponibleParaAsignacion;
use App\Rules\NotTrashed;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AsigCelularForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Asignación de celular')
                    ->description('Asocia un celular a un usuario durante un periodo.')
                    ->icon(Heroicon::OutlinedLink)
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Selectores::celular()
                                    ->required()
                                    // Solo estorba otra asignación activa si esta también lo va a estar.
                                    ->rules(fn (Get $get, ?AsigCelular $record): array => blank($get('fecha_fin'))
                                        ? [new CelularDisponibleParaAsignacion($record)]
                                        : []),
                                Selectores::usuario(
                                    modifyQueryUsing: fn (Builder $query, ?Model $record): Builder => $query
                                        ->when($record !== null, fn (Builder $query): Builder => $query->withTrashed()),
                                )
                                    ->required()
                                    ->rule(new NotTrashed(User::class)),
                                DatePicker::make('fecha_ini')
                                    ->label('Fecha de inicio')
                                    ->default(now())
                                    ->required(),
                                DatePicker::make('fecha_fin')
                                    ->label('Fecha de fin')
                                    ->afterOrEqual('fecha_ini')
                                    ->helperText('Deje vacío mientras la asignación esté activa.'),
                            ]),
                    ]),
            ]);
    }
}

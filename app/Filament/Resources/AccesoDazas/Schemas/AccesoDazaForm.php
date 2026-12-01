<?php

namespace App\Filament\Resources\AccesoDazas\Schemas;

use App\Enums\AmbienteDaza;
use App\Filament\Forms\Components\CrudSelect;
use App\Filament\Resources\Users\RelationManagers\AccesosDazaRelationManager;
use App\Models\AccesoDaza;
use App\Models\Fondo;
use App\Models\User;
use App\Rules\NombreUnicoSinMayusculas;
use App\Rules\NotTrashed;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Unique;
use Livewire\Component;

class AccesoDazaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del acceso DAZA')
                    ->description('Aquí puedes agregar información del acceso DAZA')
                    ->icon(Heroicon::OutlinedInformationCircle)
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('usuario_id')
                                    ->label('Usuario')
                                    ->relationship('usuario', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->rule(new NotTrashed(User::class))
                                    ->hiddenOn(AccesosDazaRelationManager::class),
                                TextInput::make('usuario_daza')
                                    ->label('Usuario DAZA')
                                    ->maxLength(50),
                                Select::make('nivel_acceso')
                                    ->label('Nivel de acceso')
                                    ->native(false)
                                    ->options([
                                        'Usuario Estándar' => 'Usuario Estándar',
                                        'Usuario Administrador' => 'Usuario Administrador',
                                        'Usuario de Soporte' => 'Usuario de Soporte',
                                        'Usuario de Administración' => 'Usuario de Administración',
                                    ])
                                    ->required(),
                                static::selectorDeFondo()
                                    ->required()
                                    ->live()
                                    ->unique(
                                        table: AccesoDaza::class,
                                        column: 'fondo_id',
                                        ignoreRecord: true,
                                        modifyRuleUsing: function (Unique $rule, Get $get, Component $livewire, ?AccesoDaza $record): Unique {
                                            $usuarioId = $livewire instanceof RelationManager
                                                ? $livewire->getOwnerRecord()->getKey()
                                                : $get('usuario_id');

                                            return $rule
                                                ->where('usuario_id', $usuarioId)
                                                ->where('ambiente', $get('ambiente'))
                                                ->ignore($record);
                                        },
                                    )
                                    ->validationMessages([
                                        'unique' => 'Este usuario ya tiene asignado este fondo en el ambiente seleccionado.',
                                    ]),
                                Select::make('ambiente')
                                    ->label('Ambiente')
                                    ->native(false)
                                    ->live()
                                    ->options(AmbienteDaza::class)
                                    ->required(),
                                DatePicker::make('fecha')
                                    ->default(now())
                                    ->label('Fecha'),
                                Toggle::make('estado')
                                    ->label('Activo')
                                    ->default(true)
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    /**
     * Fondos DAZA: se crean, editan y eliminan desde el desplegable. Solo se
     * ofrece «Eliminar» cuando ningún acceso (ni eliminado) usa el fondo.
     */
    protected static function selectorDeFondo(): CrudSelect
    {
        $formulario = [
            TextInput::make('codigo')
                ->label('Abreviatura del fondo')
                ->placeholder('Ej. FC')
                ->prefixIcon(Heroicon::OutlinedBanknotes)
                ->required()
                ->maxLength(20)
                ->rule(fn (?Model $record): NombreUnicoSinMayusculas => new NombreUnicoSinMayusculas(
                    Fondo::class,
                    'codigo',
                    'Ya existe un fondo con esta abreviatura.',
                    $record?->getKey(),
                ))
                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                ->autocomplete(false),
            TextInput::make('nombre_completo')
                ->label('Nombre del fondo')
                ->placeholder('Ej. Fondo de Caja')
                ->required()
                ->maxLength(200)
                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                ->autocomplete(false),
            Textarea::make('descripcion')
                ->label('Descripción')
                ->rows(3),
        ];

        return CrudSelect::make('fondo_id')
            ->label('Fondo')
            ->optionsFromModel(
                Fondo::class,
                'codigo',
                fn (Builder $query): Builder => $query->withCount([
                    'accesosDaza' => fn (Builder $accesos): Builder => $accesos->withTrashed(),
                ]),
            )
            ->getOptionLabelFromRecordUsing(fn (Fondo $record): string => filled($record->nombre_completo)
                ? "{$record->codigo} — {$record->nombre_completo}"
                : $record->codigo)
            ->optionIcon(Heroicon::OutlinedBanknotes)
            ->placeholder('Elige un fondo')
            ->noOptionsMessage('Aún no hay fondos. Usa «+ Crear» para agregar el primero.')
            ->createOptionForm($formulario)
            ->editOptionForm($formulario)
            ->createOptionModalHeading('Nuevo fondo')
            ->editOptionModalHeading('Editar fondo')
            ->canDeleteOption(fn (?Model $record): bool => $record !== null
                && (int) $record->getAttribute('accesos_daza_count') === 0
                && Gate::allows('delete', $record));
    }
}

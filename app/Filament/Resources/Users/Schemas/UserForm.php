<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Forms\Components\CrudSelect;
use App\Models\Area;
use App\Models\Cargo;
use App\Models\User;
use App\Rules\NombreUnicoSinMayusculas;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Datos personales')
                    ->description('Información básica del usuario.')
                    ->icon(Heroicon::OutlinedUser)
                    ->columns(1)
                    ->schema([
                        Grid::make([
                            'default' => 1,
                            'md' => 2,
                        ])->schema([
                            TextInput::make('nombres')
                                ->label('Nombres')
                                ->placeholder('Ej. Juan Carlos')
                                ->required()
                                ->maxLength(100)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => static::syncName($get, $set))
                                ->autocomplete('given-name'),
                            TextInput::make('apellidos')
                                ->label('Apellidos')
                                ->placeholder('Ej. Pérez López')
                                ->required()
                                ->maxLength(100)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => static::syncName($get, $set))
                                ->autocomplete('family-name'),
                            TextInput::make('carnet')
                                ->label('Carnet')
                                ->placeholder('Ej. 1234 LP')
                                ->maxLength(50),
                            TextInput::make('email')
                                ->label('Correo electrónico')
                                ->placeholder('usuario@empresa.com')
                                ->email()
                                ->required()
                                ->maxLength(100)
                                ->unique(User::class, 'email', ignoreRecord: true)
                                ->autocomplete('email')
                                ->prefixIcon(Heroicon::OutlinedEnvelope),
                        ]),
                        Hidden::make('name')
                            ->dehydrateStateUsing(fn (Get $get): string => static::fullName($get('nombres'), $get('apellidos'))),
                        Grid::make([
                            'default' => 1,
                            'md' => 2,
                        ])->schema([
                            static::campoArea(),
                            static::campoCargo(),
                        ]),
                        Grid::make([
                            'default' => 1,
                            'md' => 2,
                        ])->schema([
                            TextInput::make('telefono')
                                ->label('Teléfono')
                                ->placeholder('Ej. 7123-4567')
                                ->tel()
                                ->required()
                                ->maxLength(30)
                                ->unique(User::class, 'telefono', ignoreRecord: true)
                                ->dehydrateStateUsing(fn ($state) => filled($state) ? $state : null)
                                ->prefixIcon(Heroicon::OutlinedPhone),
                            TextInput::make('password')
                                ->label(fn ($livewire) => $livewire instanceof CreateRecord
                                    ? 'Contraseña'
                                    : 'Nueva contraseña (opcional)')
                                ->password()
                                ->revealable()
                                ->required(fn ($livewire) => $livewire instanceof CreateRecord)
                                ->live(onBlur: true)
                                ->minLength(8)
                                ->dehydrated(fn ($state) => filled($state))
                                ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                                ->helperText('Mínimo 8 caracteres.'),
                            Toggle::make('movimientoActual')
                                ->label(fn (?bool $state): string => $state ? 'Alta' : 'Baja')
                                ->onColor('success')
                                ->offColor('danger')
                                ->onIcon(Heroicon::Bolt)
                                ->offIcon(Heroicon::BoltSlash)
                                ->default(false)
                                ->live()
                                ->dehydrated(false)
                                ->hidden(fn ($livewire): bool => $livewire instanceof CreateRecord)
                                ->helperText('Da de alta o baja al usuario; se creará un movimiento en el sistema.'),
                        ]),

                    ]),
            ]);
    }

    protected static function syncName(Get $get, Set $set): void
    {
        $set('name', static::fullName($get('nombres'), $get('apellidos')));
    }

    protected static function fullName(?string $nombres, ?string $apellidos): string
    {
        return trim(implode(' ', array_filter(
            [$nombres, $apellidos],
            fn (?string $value): bool => filled($value),
        )));
    }

    /**
     * Área con «+ Crear» y menú ⋮ (Editar / Eliminar). Al cambiar de área se
     * limpia el cargo, porque los cargos dependen del área.
     */
    protected static function campoArea(): CrudSelect
    {
        $formulario = [
            TextInput::make('area')
                ->label('Nombre del área')
                ->placeholder('Ej. Tecnología de la Información')
                ->prefixIcon(Heroicon::OutlinedBuildingOffice2)
                ->required()
                ->maxLength(100)
                ->rule(fn (?Model $record): NombreUnicoSinMayusculas => new NombreUnicoSinMayusculas(
                    Area::class,
                    'area',
                    'Ya existe un área con este nombre.',
                    $record?->getKey(),
                ))
                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                ->autocomplete(false),
        ];

        return CrudSelect::make('id_area')
            ->label('Área')
            ->optionsFromModel(
                Area::class,
                'area',
                fn (Builder $query): Builder => $query->withCount([
                    'users' => fn (Builder $usuarios): Builder => $usuarios->withTrashed(),
                    'cargos',
                ]),
            )
            ->optionIcon(Heroicon::OutlinedBuildingOffice2)
            ->placeholder('Selecciona un área')
            ->noOptionsMessage('Aún no hay áreas. Usa «+ Crear» para agregar la primera.')
            ->createOptionForm($formulario)
            ->editOptionForm($formulario)
            ->createOptionModalHeading('Nueva área')
            ->editOptionModalHeading('Editar área')
            ->canDeleteOption(fn (?Model $record): bool => $record !== null
                && (int) $record->getAttribute('users_count') === 0
                && (int) $record->getAttribute('cargos_count') === 0
                && Gate::allows('delete', $record))
            ->required()
            ->live()
            ->afterStateUpdated(fn (Set $set) => $set('id_cargo', null));
    }

    /**
     * Cargo del área elegida, con «+ Crear» (queda en esa área) y menú ⋮.
     */
    protected static function campoCargo(): CrudSelect
    {
        $formulario = [
            TextInput::make('cargo')
                ->label('Nombre del cargo')
                ->placeholder('Ej. Analista de Sistemas')
                ->prefixIcon(Heroicon::OutlinedBriefcase)
                ->required()
                ->maxLength(150)
                ->rule(fn (?Model $record): NombreUnicoSinMayusculas => new NombreUnicoSinMayusculas(
                    Cargo::class,
                    'cargo',
                    'Ya existe un cargo con este nombre.',
                    $record?->getKey(),
                ))
                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                ->autocomplete(false),
        ];

        return CrudSelect::make('id_cargo')
            ->label('Cargo')
            ->optionsFromModel(
                Cargo::class,
                'cargo',
                fn (Builder $query, Get $get): Builder => $query
                    ->where('area_id', $get('id_area'))
                    ->withCount([
                        'users' => fn (Builder $usuarios): Builder => $usuarios->withTrashed(),
                        'movimientos' => fn (Builder $movimientos): Builder => $movimientos->withTrashed(),
                        'softwareCargos',
                    ]),
            )
            ->optionIcon(Heroicon::OutlinedBriefcase)
            ->placeholder(fn (Get $get): string => blank($get('id_area')) ? 'Selecciona primero un área' : 'Selecciona un cargo')
            ->noOptionsMessage('El área aún no tiene cargos. Usa «+ Crear» para agregar el primero.')
            ->helperText('Se muestran los cargos del área elegida.')
            ->createOptionForm($formulario)
            ->editOptionForm($formulario)
            ->createOptionModalHeading('Nuevo cargo')
            ->editOptionModalHeading('Editar cargo')
            ->createOptionUsing(fn (array $data, Get $get): string => (string) Cargo::query()->create([
                ...$data,
                'area_id' => $get('id_area'),
            ])->getKey())
            ->canDeleteOption(fn (?Model $record): bool => $record !== null
                && (int) $record->getAttribute('users_count') === 0
                && (int) $record->getAttribute('movimientos_count') === 0
                && (int) $record->getAttribute('software_cargos_count') === 0
                && Gate::allows('delete', $record))
            ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                if (blank($value)) {
                    return;
                }

                if (! Cargo::query()->whereKey($value)->where('area_id', $get('id_area'))->exists()) {
                    $fail('El cargo seleccionado no pertenece al área elegida.');
                }
            })
            ->disabled(fn (Get $get): bool => blank($get('id_area')))
            ->required();
    }
}

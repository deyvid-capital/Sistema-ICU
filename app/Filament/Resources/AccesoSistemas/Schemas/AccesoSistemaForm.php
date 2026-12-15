<?php

namespace App\Filament\Resources\AccesoSistemas\Schemas;

use App\Filament\Forms\Components\CrudSelect;
use App\Filament\Resources\Users\RelationManagers\AccesosSistemasRelationManager;
use App\Models\AccesoSistema;
use App\Models\NivelAcceso;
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

class AccesoSistemaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del acceso al sistema')
                    ->description('Aquí puedes agregar información del acceso al sistema')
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
                                    ->hiddenOn(AccesosSistemasRelationManager::class),
                                Select::make('id_sistema')
                                    ->label('Sistema')
                                    ->relationship('sistema', 'nombre_sistema')
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->live()
                                    ->unique(
                                        table: AccesoSistema::class,
                                        column: 'id_sistema',
                                        ignoreRecord: true,
                                        modifyRuleUsing: function (Unique $rule, Get $get, Component $livewire, ?AccesoSistema $record): Unique {
                                            $usuarioId = $livewire instanceof RelationManager
                                                ? $livewire->getOwnerRecord()->getKey()
                                                : $get('usuario_id');

                                            return $rule
                                                ->where('usuario_id', $usuarioId)
                                                ->ignore($record);
                                        },
                                    )
                                    ->validationMessages([
                                        'unique' => 'Este usuario ya tiene asignado este sistema.',
                                    ]),
                                TextInput::make('usuario_sistema')
                                    ->label('Usuario del sistema')
                                    ->maxLength(50),
                                static::selectorDeNiveles(),
                                DatePicker::make('fecha_inicio')
                                    ->label('Fecha de inicio')
                                    ->default(now()),
                                DatePicker::make('fecha_fin')
                                    ->label('Fecha de fin')
                                    ->afterOrEqual('fecha_inicio'),
                                Toggle::make('estado')
                                    ->label('Activo')
                                    ->default(true)
                                    ->required(),
                            ]),
                        Textarea::make('observaciones')
                            ->label('Observaciones')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Niveles de acceso: varios por acceso, del catálogo NivelAcceso. Se crean, editan
     * y eliminan desde el mismo selector; los que están en uso no se pueden eliminar.
     */
    public static function selectorDeNiveles(): CrudSelect
    {
        $formulario = [
            TextInput::make('nombre')
                ->label('Nombre')
                ->placeholder('Ej. Exchange Administrador')
                ->prefixIcon(Heroicon::OutlinedShieldCheck)
                ->required()
                ->maxLength(100)
                ->rule(fn (?Model $record): NombreUnicoSinMayusculas => new NombreUnicoSinMayusculas(
                    NivelAcceso::class,
                    'nombre',
                    'Ya existe un nivel de acceso con este nombre.',
                    $record?->getKey(),
                ))
                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                ->autocomplete(false),
        ];

        return CrudSelect::make('niveles_acceso')
            ->label('Nivel de acceso')
            ->multiple()
            ->optionsFromModel(
                NivelAcceso::class,
                'nombre',
                fn (Builder $query): Builder => $query->withCount('accesosSistemas')->orderBy('nombre'),
            )
            ->optionIcon(Heroicon::OutlinedShieldCheck)
            ->placeholder('Elige uno o varios niveles')
            ->noOptionsMessage('Aún no hay niveles. Usa «+ Crear» para agregar el primero.')
            ->createOptionForm($formulario)
            ->editOptionForm($formulario)
            ->createOptionModalHeading('Nuevo nivel de acceso')
            ->editOptionModalHeading('Editar nivel de acceso')
            ->canDeleteOption(fn (?Model $record): bool => $record instanceof NivelAcceso
                && (int) $record->getAttribute('accesos_sistemas_count') === 0
                && Gate::allows('delete', $record))
            ->afterStateHydrated(function (CrudSelect $component, ?AccesoSistema $record): void {
                $component->state($record?->nivelesAcceso()->pluck('niveles_acceso.id')->map(fn (int $id): string => (string) $id)->all() ?? []);
            })
            ->dehydrated(false)
            ->saveRelationshipsUsing(fn (AccesoSistema $record, ?array $state): array => $record->nivelesAcceso()->sync(
                array_map('intval', array_filter($state ?? [], 'filled')),
            ));
    }
}

<?php

namespace App\Filament\Resources\AccesoVirtuals\Schemas;

use App\Filament\Forms\Components\CrudSelect;
use App\Filament\Resources\Concerns\ShowsUsuarioFortitoken;
use App\Filament\Resources\Users\RelationManagers\AccesosVirtualRelationManager;
use App\Models\AccesoVirtual;
use App\Models\RecursoVpn;
use App\Models\User;
use App\Models\Virtual;
use App\Rules\NombreUnicoSinMayusculas;
use App\Rules\NotTrashed;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Unique;

class AccesoVirtualForm
{
    use ShowsUsuarioFortitoken;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del acceso virtual')
                    ->description('Asigna una máquina virtual al colaborador. El recurso VPN es opcional.')
                    ->icon(Heroicon::OutlinedAtSymbol)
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
                                    ->live()
                                    ->rule(new NotTrashed(User::class))
                                    ->hiddenOn(AccesosVirtualRelationManager::class),
                                static::fortitokenFormPlaceholder(),
                                static::selectorDeMaquinaVirtual()
                                    ->required()
                                    ->live()
                                    ->unique(
                                        ignoreRecord: true,
                                        modifyRuleUsing: function (Unique $rule, Get $get, ?AccesoVirtual $record): Unique {
                                            $usuarioId = $get('usuario_id') ?? $record?->usuario_id;

                                            $rule = $rule->where('usuario_id', $usuarioId);

                                            $vpnId = $get('vpn_id');

                                            if (blank($vpnId)) {
                                                return $rule->whereNull('vpn_id')->ignore($record);
                                            }

                                            return $rule->where('vpn_id', $vpnId)->ignore($record);
                                        },
                                    ),
                                static::selectorDeRecursoVpn()
                                    ->nullable()
                                    ->live()
                                    ->unique(
                                        ignoreRecord: true,
                                        modifyRuleUsing: function (Unique $rule, Get $get, ?AccesoVirtual $record): Unique {
                                            $usuarioId = $get('usuario_id') ?? $record?->usuario_id;

                                            $rule = $rule
                                                ->where('usuario_id', $usuarioId)
                                                ->where('virtual_id', $get('virtual_id'));

                                            $vpnId = $get('vpn_id');

                                            if (blank($vpnId)) {
                                                return $rule->whereNull('vpn_id')->ignore($record);
                                            }

                                            return $rule->where('vpn_id', $vpnId)->ignore($record);
                                        },
                                    ),
                                Toggle::make('estado')
                                    ->label('Activo')
                                    ->default(true)
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    /**
     * Máquinas virtuales: se crean, editan y eliminan desde el desplegable. Las
     * inactivas se siguen mostrando, marcadas, para no ocultar asignaciones viejas.
     */
    protected static function selectorDeMaquinaVirtual(): CrudSelect
    {
        $formulario = [
            TextInput::make('maquina_virtual')
                ->label('Nombre de la VM')
                ->placeholder('Ej. VM-CONTABILIDAD-01')
                ->prefixIcon(Heroicon::OutlinedCloud)
                ->required()
                ->maxLength(100)
                ->rule(fn (?Model $record): NombreUnicoSinMayusculas => new NombreUnicoSinMayusculas(Virtual::class, 'maquina_virtual', 'Ya existe una máquina virtual con este nombre.', $record?->getKey()))
                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                ->autocomplete(false),
            Toggle::make('estado')
                ->label('Activa')
                ->default(true),
        ];

        return CrudSelect::make('virtual_id')
            ->label('Máquina virtual')
            ->optionsFromModel(
                Virtual::class,
                'maquina_virtual',
                fn (Builder $query): Builder => $query->withCount(['accesosVirtual' => fn (Builder $accesos): Builder => $accesos->withTrashed()]),
            )
            ->getOptionLabelFromRecordUsing(fn (Virtual $record): string => $record->estado
                ? $record->maquina_virtual
                : "{$record->maquina_virtual} (inactiva)")
            ->optionIcon(fn (?Model $record): Heroicon => $record?->getAttribute('estado') === false
                ? Heroicon::OutlinedNoSymbol
                : Heroicon::OutlinedCloud)
            ->placeholder('Elige una máquina virtual')
            ->noOptionsMessage('Aún no hay máquinas virtuales. Usa «+ Crear» para agregar la primera.')
            ->createOptionForm($formulario)
            ->editOptionForm($formulario)
            ->createOptionModalHeading('Nueva máquina virtual')
            ->editOptionModalHeading('Editar máquina virtual')
            ->canDeleteOption(fn (?Model $record): bool => static::sePuedeEliminar($record));
    }

    /**
     * Recursos VPN (opcional en el acceso): mismo comportamiento que las máquinas virtuales.
     */
    protected static function selectorDeRecursoVpn(): CrudSelect
    {
        $formulario = [
            TextInput::make('nombre_vpn')
                ->label('Nombre del recurso')
                ->placeholder('Ej. VPN-FORTI-CONTABILIDAD')
                ->prefixIcon(Heroicon::OutlinedLockClosed)
                ->required()
                ->maxLength(200)
                ->rule(fn (?Model $record): NombreUnicoSinMayusculas => new NombreUnicoSinMayusculas(RecursoVpn::class, 'nombre_vpn', 'Ya existe un recurso VPN con este nombre.', $record?->getKey()))
                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                ->autocomplete(false),
            Toggle::make('estado')
                ->label('Activo')
                ->default(true),
            Textarea::make('descripcion')
                ->label('Descripción')
                ->rows(3),
        ];

        return CrudSelect::make('vpn_id')
            ->label('Recurso VPN')
            ->optionsFromModel(
                RecursoVpn::class,
                'nombre_vpn',
                fn (Builder $query): Builder => $query->withCount(['accesosVirtual' => fn (Builder $accesos): Builder => $accesos->withTrashed()]),
            )
            ->getOptionLabelFromRecordUsing(fn (RecursoVpn $record): string => $record->estado
                ? $record->nombre_vpn
                : "{$record->nombre_vpn} (inactivo)")
            ->optionIcon(fn (?Model $record): Heroicon => $record?->getAttribute('estado') === false
                ? Heroicon::OutlinedNoSymbol
                : Heroicon::OutlinedLockClosed)
            ->placeholder('Sin recurso VPN')
            ->noOptionsMessage('Aún no hay recursos VPN. Usa «+ Crear» para agregar el primero.')
            ->createOptionForm($formulario)
            ->editOptionForm($formulario)
            ->createOptionModalHeading('Nuevo recurso VPN')
            ->editOptionModalHeading('Editar recurso VPN')
            ->canDeleteOption(fn (?Model $record): bool => static::sePuedeEliminar($record));
    }

    /**
     * «Eliminar» solo aparece si ningún acceso (ni eliminado) usa la opción.
     */
    protected static function sePuedeEliminar(?Model $record): bool
    {
        return $record !== null
            && (int) $record->getAttribute('accesos_virtual_count') === 0
            && Gate::allows('delete', $record);
    }
}

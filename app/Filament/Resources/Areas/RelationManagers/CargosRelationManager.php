<?php

namespace App\Filament\Resources\Areas\RelationManagers;

use App\Models\Cargo;
use App\Models\Software;
use App\Models\SoftwareCargo;
use App\Rules\NombreUnicoSinMayusculas;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Cargos del área. Es el único lugar donde se gestionan los cargos (ya no hay
 * resource propio), incluido el software autorizado de cada cargo.
 */
class CargosRelationManager extends RelationManager
{
    protected static string $relationship = 'cargos';

    protected static ?string $title = 'Cargos';

    protected static ?string $modelLabel = 'cargo';

    protected static ?string $pluralModelLabel = 'cargos';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('cargo')
                    ->label('Cargo')
                    ->required()
                    ->maxLength(150)
                    ->rule(fn (?Model $record): NombreUnicoSinMayusculas => new NombreUnicoSinMayusculas(
                        Cargo::class,
                        'cargo',
                        'Ya existe un cargo con este nombre en esta área.',
                        $record?->getKey(),
                        ['area_id' => $this->getOwnerRecord()->getKey()],
                    )),
                Textarea::make('descripcion')
                    ->label('Descripción')
                    ->columnSpanFull(),
                static::campoSoftwareDelCargo(),
            ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('cargo')
                    ->label('Cargo'),
                TextEntry::make('descripcion')
                    ->label('Descripción')
                    ->placeholder('Sin descripción')
                    ->columnSpanFull(),
                TextEntry::make('software')
                    ->label('Software del cargo')
                    ->state(fn (Cargo $record): array => $record->softwareCargos()
                        ->with('software')
                        ->get()
                        ->map(fn (SoftwareCargo $relacion): ?string => $relacion->software?->nombre_software)
                        ->filter()
                        ->sort()
                        ->values()
                        ->all())
                    ->badge()
                    ->placeholder('Sin software asignado')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—'),
                TextEntry::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('cargo')
            ->defaultSort('cargo')
            ->striped()
            ->paginated([10, 25, 50])
            ->columns([
                TextColumn::make('cargo')
                    ->label('Cargo')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->icon(Heroicon::OutlinedBriefcase),
                TextColumn::make('descripcion')
                    ->label('Descripción')
                    ->limit(50)
                    ->placeholder('Sin descripción')
                    ->toggleable(),
                TextColumn::make('users_count')
                    ->label('Usuarios')
                    ->counts('users')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('software_cargos_count')
                    ->label('Software')
                    ->counts('softwareCargos')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Nuevo cargo')
                    ->successNotificationTitle('Cargo creado correctamente'),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()
                        ->label('Ver'),
                    EditAction::make()
                        ->label('Editar')
                        ->successNotificationTitle('Cargo actualizado correctamente'),
                    DeleteAction::make()
                        ->label('Eliminar')
                        ->successNotificationTitle('Cargo eliminado correctamente'),
                ])
                    ->label('Acciones')
                    ->icon(Heroicon::OutlinedEllipsisVertical)
                    ->color('info')
                    ->button()
                    ->tooltip('Acciones'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Eliminar seleccionados')
                        ->successNotificationTitle('Cargos eliminados correctamente'),
                ])
                    ->label('Acciones masivas'),
            ]);
    }

    /**
     * Software autorizado para el cargo (tabla software_cargos). Cada alta o baja
     * se guarda como un registro SoftwareCargo para que quede en la auditoría.
     */
    protected static function campoSoftwareDelCargo(): Select
    {
        return Select::make('software_ids')
            ->label('Software del cargo')
            ->helperText('Las personas con este cargo lo reciben con «Asignar por cargo».')
            ->multiple()
            ->searchable()
            ->preload()
            ->options(fn (): array => Software::query()
                ->orderBy('nombre_software')
                ->pluck('nombre_software', 'id_software')
                ->all())
            ->afterStateHydrated(function (Select $component, ?Cargo $record): void {
                $component->state($record?->softwareCargos()->pluck('software_id')->map(fn (mixed $id): string => (string) $id)->all() ?? []);
            })
            ->dehydrated(false)
            ->saveRelationshipsUsing(function (Cargo $record, ?array $state): void {
                $elegidos = collect($state ?? [])->map(fn (mixed $id): int => (int) $id)->unique();
                $actuales = $record->softwareCargos()->get();

                $actuales
                    ->reject(fn (SoftwareCargo $relacion): bool => $elegidos->contains((int) $relacion->software_id))
                    ->each(fn (SoftwareCargo $relacion): ?bool => $relacion->delete());

                $elegidos
                    ->diff($actuales->pluck('software_id')->map(fn (mixed $id): int => (int) $id))
                    ->each(fn (int $softwareId): SoftwareCargo => $record->softwareCargos()->create(['software_id' => $softwareId]));
            })
            ->visible(fn (): bool => Gate::allows('viewAny', SoftwareCargo::class))
            ->disabled(fn (): bool => ! (Gate::allows('create', SoftwareCargo::class) && Gate::allows('deleteAny', SoftwareCargo::class)))
            ->columnSpanFull();
    }
}

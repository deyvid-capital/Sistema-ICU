<?php

namespace App\Filament\Resources\Cargos;

use App\Filament\Actions\GuiaImportAction;
use App\Filament\Clusters\Usuarios\UsuariosCluster;
use App\Filament\Imports\CargoImporter;
use App\Filament\Resources\Areas\RelationManagers\CargosRelationManager;
use App\Filament\Resources\Cargos\Pages\ManageCargos;
use App\Models\Cargo;
use App\Models\Software;
use App\Models\SoftwareCargo;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class CargoResource extends Resource
{
    protected static ?string $model = Cargo::class;

    protected static ?string $cluster = UsuariosCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?string $recordTitleAttribute = 'cargo';

    protected static ?string $navigationLabel = 'Cargos';

    protected static ?string $modelLabel = 'cargo';

    protected static ?string $pluralModelLabel = 'cargos';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('area_id')
                    ->label('Área')
                    ->relationship('area', 'area')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->hiddenOn(CargosRelationManager::class),
                TextInput::make('cargo')
                    ->label('Cargo')
                    ->required()
                    ->maxLength(150)
                    ->unique(Cargo::class, 'cargo', ignoreRecord: true),
                Textarea::make('descripcion')
                    ->label('Descripción')
                    ->columnSpanFull(),
                static::campoSoftwareDelCargo(),
            ]);
    }

    /**
     * Software autorizado para el cargo (tabla software_cargos). Reemplaza al
     * antiguo resource «Software por cargo»: cada alta o baja se guarda como un
     * registro SoftwareCargo para que quede en la auditoría.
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

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('area.area')
                    ->label('Área')
                    ->placeholder('Sin área asignada'),
                TextEntry::make('cargo')
                    ->label('Cargo'),
                TextEntry::make('descripcion')
                    ->label('Descripción')
                    ->placeholder('Sin descripción')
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

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('cargo')
            ->defaultSort('cargo')
            ->striped()
            ->paginated([10, 25, 50])
            ->headerActions([
                GuiaImportAction::make()
                    ->importer(CargoImporter::class)
                    ->maxRows(200)
                    ->label('Importar')
                    ->modalHeading('Importar cargos'),
            ])
            ->columns([
                TextColumn::make('area.area')
                    ->label('Área')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info')
                    ->placeholder('Sin área asignada')
                    ->hiddenOn(CargosRelationManager::class),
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
                    ->color('info'),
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
            ->filters([
                SelectFilter::make('area_id')
                    ->label('Área')
                    ->relationship('area', 'area')
                    ->searchable()
                    ->preload(),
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
     * @return array<int, string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['cargo', 'descripcion'];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCargos::route('/'),
        ];
    }
}

<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Resources\Concerns\HasRegistroInfolistSection;
use App\Filament\Resources\Users\RelationManagers\Concerns\HasOwnerRecordCountBadge;
use App\Models\AccUdCompartida;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

/**
 * Unidades compartidas de DAZA del usuario. Se gestionan solo desde la ficha del
 * usuario (ya no hay resource en el cluster de Accesos).
 */
class UnidadesCompartidasRelationManager extends RelationManager
{
    use HasOwnerRecordCountBadge;
    use HasRegistroInfolistSection;

    protected static string $relationship = 'unidadesCompartidas';

    protected static ?string $title = 'Unidades compartidas';

    /**
     * @var array<string, string>
     */
    private const UNIDADES = [
        'Daza Producción (P)' => 'Daza Producción (P)',
        'Daza Contingencia (Q)' => 'Daza Contingencia (Q)',
        'Daza Test (T)' => 'Daza Test (T)',
    ];

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos de la unidad compartida')
                    ->description('Unidades compartidas del usuario para el sistema DAZA.')
                    ->icon(Heroicon::OutlinedFolderOpen)
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('unidad_compartida')
                                    ->label('Unidad compartida')
                                    ->options(self::UNIDADES)
                                    ->native(false)
                                    ->required()
                                    // Una misma unidad no se asigna dos veces al mismo usuario.
                                    ->unique(
                                        table: AccUdCompartida::class,
                                        column: 'unidad_compartida',
                                        ignoreRecord: true,
                                        modifyRuleUsing: fn (Unique $rule, ?AccUdCompartida $record): Unique => $rule
                                            ->where('usuario_id', $this->getOwnerRecord()->getKey())
                                            ->ignore($record),
                                    )
                                    ->validationMessages([
                                        'unique' => 'Este usuario ya tiene asignada esta unidad compartida.',
                                    ]),
                                Toggle::make('estado')
                                    ->label('Activo')
                                    ->default(true)
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Acceso a unidad compartida')
                    ->description('Permiso del colaborador sobre una unidad de red compartida.')
                    ->icon(Heroicon::OutlinedFolderOpen)
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextEntry::make('unidad_compartida')
                            ->label('Unidad compartida')
                            ->icon(Heroicon::OutlinedServerStack)
                            ->placeholder('—'),
                        IconEntry::make('estado')
                            ->label('Activo')
                            ->boolean(),
                    ]),
                static::registroInfolistSection(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->columns([
                TextColumn::make('unidad_compartida')
                    ->label('Unidad compartida')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info'),
                IconColumn::make('estado')
                    ->label('Activo')
                    ->boolean()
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
                TextColumn::make('deleted_at')
                    ->label('Eliminado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        '1' => 'Activo',
                        '0' => 'Inactivo',
                    ])
                    ->native(false)
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null)
                        ? $query
                        : $query->where('estado', (bool) (int) $data['value'])),
                TrashedFilter::make()
                    ->label('Estado del registro'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Asignar unidad')
                    ->successNotificationTitle('Unidad registrada correctamente'),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()
                        ->label('Ver'),
                    EditAction::make()
                        ->label('Editar')
                        ->visible(fn (AccUdCompartida $record): bool => ! $record->trashed()),
                    DeleteAction::make()
                        ->label('Eliminar')
                        ->visible(fn (AccUdCompartida $record): bool => ! $record->trashed())
                        ->successNotificationTitle('Asignación eliminada correctamente'),
                    ForceDeleteAction::make()
                        ->label('Eliminar permanentemente')
                        ->visible(fn (AccUdCompartida $record): bool => $record->trashed())
                        ->successNotificationTitle('Asignación eliminada permanentemente'),
                    RestoreAction::make()
                        ->label('Restaurar')
                        ->visible(fn (AccUdCompartida $record): bool => $record->trashed())
                        ->successNotificationTitle('Asignación restaurada correctamente'),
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
                        ->successNotificationTitle('Asignaciones eliminadas correctamente'),
                    ForceDeleteBulkAction::make()
                        ->label('Eliminar permanentemente')
                        ->successNotificationTitle('Asignaciones eliminadas permanentemente'),
                    RestoreBulkAction::make()
                        ->label('Restaurar seleccionados')
                        ->successNotificationTitle('Asignaciones restauradas correctamente'),
                ])
                    ->label('Acciones masivas'),
            ]);
    }
}

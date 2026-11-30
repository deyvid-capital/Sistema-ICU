<?php

namespace App\Filament\Resources\Celulares\RelationManagers;

use App\Filament\Forms\Components\CrudSelect;
use App\Filament\Resources\Users\RelationManagers\Concerns\HasOwnerRecordCountBadge;
use App\Models\AsigCargadorCel;
use App\Models\CargadorCel;
use App\Rules\CargadorCelSinAsignar;
use App\Rules\NotTrashed;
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
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Cargadores del celular. Reemplaza a los resources «Cargadores de celular» y
 * «Asignación de cargador de celular»: el cargador pertenece al celular, así que
 * se asigna desde aquí, y el catálogo de cargadores se gestiona desde el mismo
 * selector (crear, editar y eliminar).
 */
class CargadoresRelationManager extends RelationManager
{
    use HasOwnerRecordCountBadge;

    protected static string $relationship = 'asignacionesCargador';

    protected static ?string $title = 'Cargadores';

    protected static ?string $modelLabel = 'cargador';

    protected static ?string $pluralModelLabel = 'cargadores';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)
                    ->schema([
                        static::selectorDeCargador(),
                        DatePicker::make('fecha')
                            ->label('Fecha')
                            ->default(now()),
                        Textarea::make('motivo')
                            ->label('Motivo')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('fecha', 'desc')
            ->striped()
            ->paginated([10, 25, 50])
            ->columns([
                TextColumn::make('cargador.serial')
                    ->label('Serial')
                    ->searchable()
                    ->weight('medium')
                    ->icon(Heroicon::OutlinedBolt),
                TextColumn::make('cargador.modelo')
                    ->label('Modelo')
                    ->placeholder('—'),
                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('motivo')
                    ->label('Motivo')
                    ->limit(50)
                    ->placeholder('—'),
                TextColumn::make('deleted_at')
                    ->label('Eliminada')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('—'),
            ])
            ->filters([
                TrashedFilter::make()
                    ->label('Estado del registro'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Asignar cargador')
                    ->successNotificationTitle('Cargador asignado correctamente'),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()->label('Ver'),
                    EditAction::make()
                        ->label('Editar')
                        ->visible(fn (AsigCargadorCel $record): bool => ! $record->trashed()),
                    DeleteAction::make()
                        ->label('Quitar')
                        ->modalHeading('Quitar cargador del celular')
                        ->visible(fn (AsigCargadorCel $record): bool => ! $record->trashed())
                        ->successNotificationTitle('Cargador quitado correctamente'),
                    ForceDeleteAction::make()
                        ->label('Eliminar permanentemente')
                        ->visible(fn (AsigCargadorCel $record): bool => $record->trashed())
                        ->successNotificationTitle('Asignación eliminada permanentemente'),
                    RestoreAction::make()
                        ->label('Restaurar')
                        ->visible(fn (AsigCargadorCel $record): bool => $record->trashed())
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
                    DeleteBulkAction::make()->label('Quitar seleccionados'),
                    ForceDeleteBulkAction::make()->label('Eliminar permanentemente'),
                    RestoreBulkAction::make()->label('Restaurar seleccionados'),
                ])->label('Acciones masivas'),
            ]);
    }

    /**
     * Solo ofrece cargadores libres (más el de la asignación que se edita). El
     * serial es la llave del cargador: se escribe al crearlo y no cambia.
     */
    protected static function selectorDeCargador(): CrudSelect
    {
        $datosDelCargador = fn (): array => [
            TextInput::make('modelo')
                ->label('Modelo')
                ->placeholder('Ej. Samsung EP-TA800')
                ->maxLength(100),
            RichEditor::make('observacion')
                ->label('Observación')
                ->nullable()
                ->toolbarButtons([
                    ['bold', 'italic', 'underline', 'strike', 'link'],
                    ['bulletList', 'orderedList'],
                    ['undo', 'redo'],
                ]),
        ];

        return CrudSelect::make('cargador_serial')
            ->label('Cargador')
            ->optionsFromModel(
                CargadorCel::class,
                'serial',
                fn (Builder $query, ?AsigCargadorCel $record): Builder => $query
                    ->withCount(['asignaciones' => fn (Builder $asignaciones): Builder => $asignaciones->withTrashed()])
                    ->whereDoesntHave(
                        'asignaciones',
                        fn (Builder $asignaciones): Builder => $asignaciones->when(
                            $record !== null,
                            fn (Builder $otras): Builder => $otras->whereKeyNot($record->getKey()),
                        ),
                    ),
            )
            ->getOptionLabelFromRecordUsing(fn (CargadorCel $record): string => filled($record->modelo)
                ? "{$record->serial} — {$record->modelo}"
                : $record->serial)
            ->optionIcon(Heroicon::OutlinedBolt)
            ->placeholder('Elige un cargador libre')
            ->noOptionsMessage('No hay cargadores libres. Usa «+ Crear» para registrar uno.')
            ->createOptionForm(fn (): array => [
                TextInput::make('serial')
                    ->label('Serial')
                    ->prefixIcon(Heroicon::OutlinedBolt)
                    ->required()
                    ->maxLength(50)
                    // Incluye los eliminados: el serial es la llave primaria.
                    ->unique(table: 'cargadores_celulares', column: 'serial')
                    ->validationMessages(['unique' => 'Ya existe un cargador con este serial (puede estar eliminado).'])
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                    ->autocomplete(false),
                ...$datosDelCargador(),
            ])
            ->editOptionForm($datosDelCargador)
            ->createOptionModalHeading('Nuevo cargador de celular')
            ->editOptionModalHeading('Editar cargador de celular')
            ->canDeleteOption(fn (?Model $record): bool => $record !== null
                && (int) $record->getAttribute('asignaciones_count') === 0
                && Gate::allows('delete', $record))
            ->helperText('Solo se listan cargadores que no están asignados a otro celular.')
            ->required()
            ->rule(new NotTrashed(CargadorCel::class))
            ->rules(fn (?AsigCargadorCel $record): array => [new CargadorCelSinAsignar($record)])
            ->columnSpanFull();
    }
}

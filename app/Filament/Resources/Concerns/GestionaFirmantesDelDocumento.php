<?php

namespace App\Filament\Resources\Concerns;

use App\Models\Firmante;
use App\Models\User;
use App\Rules\NotTrashed;
use App\Support\FirmanteDocumentoConfig;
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
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

/**
 * Formulario y tabla de los firmantes de un documento (entregas, recepciones y
 * notas de equipos y celulares). Reemplaza al antiguo FirmanteResource, que solo
 * servía para guardar este esquema: los firmantes se gestionan siempre desde su
 * documento, que define el tipo y las posiciones disponibles.
 *
 * Se usa en un RelationManager de la relación polimórfica «firmantes».
 */
trait GestionaFirmantesDelDocumento
{
    public function form(Schema $schema): Schema
    {
        $tipoDeDocumento = $this->getOwnerRecord()::class;

        return $schema
            ->components([
                Section::make('Firmante')
                    ->description('Usuario interno que firma el documento. La posición depende del tipo de formulario PDF.')
                    ->icon(Heroicon::OutlinedPencilSquare)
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
                                    ->rule(new NotTrashed(User::class)),
                                DatePicker::make('fecha')
                                    ->label('Fecha de firma')
                                    ->default(now())
                                    ->required(),
                                Select::make('posicion')
                                    ->label('Posición')
                                    ->options(FirmanteDocumentoConfig::optionsFor($tipoDeDocumento))
                                    ->required()
                                    ->native(false)
                                    ->helperText(sprintf(
                                        'Máximo %d firmante(s) según el documento.',
                                        FirmanteDocumentoConfig::maxFirmantes($tipoDeDocumento),
                                    )),
                            ]),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('fecha', 'desc')
            ->striped()
            ->paginated([10, 25, 50])
            ->columns([
                TextColumn::make('usuario.name')
                    ->label('Usuario')
                    ->searchable()
                    ->weight('medium')
                    ->icon(Heroicon::OutlinedUser),
                TextColumn::make('fecha')
                    ->label('Fecha de firma')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('posicion')
                    ->label('Posición')
                    ->badge()
                    ->sortable(),
                TextColumn::make('deleted_at')
                    ->label('Eliminado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('—'),
            ])
            ->filters([
                TrashedFilter::make()
                    ->label('Estado del registro'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Agregar firmante')
                    ->successNotificationTitle('Firmante registrado correctamente'),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()->label('Ver'),
                    EditAction::make()
                        ->label('Editar')
                        ->visible(fn (Firmante $record): bool => ! $record->trashed()),
                    DeleteAction::make()
                        ->label('Eliminar')
                        ->visible(fn (Firmante $record): bool => ! $record->trashed())
                        ->successNotificationTitle('Firmante eliminado correctamente'),
                    ForceDeleteAction::make()
                        ->label('Eliminar permanentemente')
                        ->visible(fn (Firmante $record): bool => $record->trashed())
                        ->successNotificationTitle('Firmante eliminado permanentemente'),
                    RestoreAction::make()
                        ->label('Restaurar')
                        ->visible(fn (Firmante $record): bool => $record->trashed())
                        ->successNotificationTitle('Firmante restaurado correctamente'),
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
                        ->successNotificationTitle('Firmantes eliminados correctamente'),
                    ForceDeleteBulkAction::make()
                        ->label('Eliminar permanentemente')
                        ->successNotificationTitle('Firmantes eliminados permanentemente'),
                    RestoreBulkAction::make()
                        ->label('Restaurar seleccionados')
                        ->successNotificationTitle('Firmantes restaurados correctamente'),
                ])
                    ->label('Acciones masivas'),
            ]);
    }
}

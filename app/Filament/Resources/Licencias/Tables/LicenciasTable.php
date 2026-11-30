<?php

namespace App\Filament\Resources\Licencias\Tables;

use App\Enums\OrigenLicencia;
use App\Filament\Resources\Licencias\LicenciaResource;
use App\Models\Licencia;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LicenciasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('licenciasUsuariosActivas'))
            ->recordUrl(fn (Licencia $record): string => LicenciaResource::getUrl('edit', ['record' => $record]))
            ->defaultSort('nombre_licencia')
            ->striped()
            ->paginated([10, 25, 50])
            ->columns([
                TextColumn::make('nombre_licencia')
                    ->label('Nombre de la licencia')
                    ->weight('medium')
                    ->icon(Heroicon::OutlinedKey)
                    ->sortable()
                    ->searchable(),
                TextColumn::make('categoria')
                    ->label('Categoria')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('origen')
                    ->label('Origen')
                    ->badge()
                    ->sortable(),
                TextColumn::make('sku_part_number')
                    ->label('Código técnico')
                    ->fontFamily('mono')
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('total_licencias')
                    ->label('Total')
                    ->sortable()
                    ->alignEnd(),
                TextColumn::make('asignadas_mostradas')
                    ->label('Asignadas')
                    ->state(fn (Licencia $record): int => $record->asignadasParaMostrar())
                    ->tooltip(fn (Licencia $record): ?string => $record->esDeGraph()
                        ? "Según Microsoft. Asignaciones en ICU: {$record->asignadas}"
                        : null)
                    ->alignEnd()
                    ->color(fn (Licencia $record): string => $record->asignadasParaMostrar() >= $record->total_licencias
                        ? 'danger'
                        : 'success'),
                TextColumn::make('disponibles_mostradas')
                    ->label('Disponibles')
                    ->state(fn (Licencia $record): int => $record->disponiblesParaMostrar())
                    ->alignEnd(),
                TextColumn::make('suspendidas')
                    ->label('Suspendidas')
                    ->placeholder('—')
                    ->alignEnd()
                    ->toggleable(),
                TextColumn::make('en_advertencia')
                    ->label('Advertencia')
                    ->placeholder('—')
                    ->alignEnd()
                    ->toggleable(),
                TextColumn::make('licencias_usuarios_activas_count')
                    ->label('Asignadas en ICU')
                    ->counts('licenciasUsuariosActivas')
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('estado')
                    ->label('Activa')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('estado_graph')
                    ->label('Estado en Microsoft')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'Enabled' ? 'success' : 'warning')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('last_seen_at')
                    ->label('Vista en Microsoft')
                    ->since()
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
                SelectFilter::make('categoria')
                    ->label('Categoria')
                    ->options([
                        'MICROSOFT' => 'MICROSOFT',
                        'ADOBE' => 'ADOBE',
                        'ANTIVIRUS' => 'ANTIVIRUS',
                        'VPN' => 'VPN',
                        'OTRO' => 'OTRO',
                    ]),
                SelectFilter::make('origen')
                    ->label('Origen')
                    ->options(OrigenLicencia::class),
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        '1' => 'Activa',
                        '0' => 'Inactiva',
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()
                        ->label('Ver'),
                    EditAction::make()
                        ->label('Editar'),
                    DeleteAction::make()
                        ->label('Eliminar')
                        ->requiresConfirmation()
                        ->successNotificationTitle('Licencia eliminada correctamente'),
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
                        ->label('Eliminar seleccionadas')
                        ->successNotificationTitle('Licencias eliminadas correctamente'),
                ]),
            ]);
    }
}

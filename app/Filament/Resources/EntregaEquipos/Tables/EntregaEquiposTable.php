<?php

namespace App\Filament\Resources\EntregaEquipos\Tables;

use App\Enums\AccesorioEquipo;
use App\Enums\EquipoFormularioPdfTipo;
use App\Filament\Resources\Concerns\AccionesDocumentoDeAsignacion;
use App\Filament\Resources\Concerns\EquipoFormularioPdfActions;
use App\Filament\Resources\Concerns\FirmaEnOrigenActions;
use App\Filament\Resources\EntregaEquipos\EntregaEquipoResource;
use App\Models\EntregaEquipo;
use App\Services\Asignaciones\AsignacionesEquipo;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EntregaEquiposTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['asignacion.usuario', 'asignacion.recepcion']))
            ->recordUrl(fn (EntregaEquipo $record): string => EntregaEquipoResource::canEdit($record)
                ? EntregaEquipoResource::getUrl('edit', ['record' => $record])
                : EntregaEquipoResource::getUrl('view', ['record' => $record]))
            ->defaultSort('fecha', 'desc')
            ->striped()
            ->paginated([10, 25, 50])
            ->columns([
                TextColumn::make('asignacion.service_tag')
                    ->label('Equipo')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->icon(Heroicon::OutlinedComputerDesktop)
                    ->placeholder('—'),
                TextColumn::make('asignacion.usuario.name')
                    ->label('Usuario')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('numero')
                    ->label('Número')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('fecha')
                    ->label('Fecha de entrega')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('asignacion.fecha_fin')
                    ->label('Recepción')
                    ->date('d/m/Y')
                    ->badge()
                    ->color('gray')
                    ->placeholder('Pendiente'),
                TextColumn::make('accesorios')
                    ->label('Accesorios')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => AccesorioEquipo::tryFrom($state)?->getLabel() ?? $state)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                FirmaEnOrigenActions::columnaEstado(EquipoFormularioPdfActions::resolverPdf()),
            ])
            ->filters([
                TernaryFilter::make('pendientes')
                    ->label('Recepción')
                    ->placeholder('Todas')
                    ->trueLabel('Pendientes (equipo entregado)')
                    ->falseLabel('Recibidas')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereHas('asignacion', fn (Builder $q): Builder => $q->whereNull('fecha_fin')),
                        false: fn (Builder $query): Builder => $query->whereHas('asignacion', fn (Builder $q): Builder => $q->whereNotNull('fecha_fin')),
                    ),
                FirmaEnOrigenActions::filtroEstado('pdfs'),
            ])
            ->recordActions([
                ActionGroup::make([
                    ...EquipoFormularioPdfActions::make(EquipoFormularioPdfTipo::Entrega),
                    ViewAction::make()->label('Ver'),
                    EditAction::make()->label('Editar'),
                    AccionesDocumentoDeAsignacion::eliminarEntrega(AsignacionesEquipo::class),
                ])
                    ->label('Acciones')
                    ->icon(Heroicon::OutlinedEllipsisVertical)
                    ->color('info')
                    ->button()
                    ->tooltip('Acciones'),
            ]);
    }
}

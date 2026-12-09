<?php

namespace App\Filament\Resources\RecepcionEquipos\Tables;

use App\Enums\EquipoFormularioPdfTipo;
use App\Enums\OrigenRecepcion;
use App\Filament\Resources\Concerns\AccionesDocumentoDeAsignacion;
use App\Filament\Resources\Concerns\EquipoFormularioPdfActions;
use App\Filament\Resources\Concerns\FirmaEnOrigenActions;
use App\Filament\Resources\RecepcionEquipos\RecepcionEquipoResource;
use App\Models\RecepcionEquipo;
use App\Services\Asignaciones\AsignacionesEquipo;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RecepcionEquiposTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['asignacion.usuario', 'asignacion.entrega']))
            ->recordUrl(fn (RecepcionEquipo $record): string => RecepcionEquipoResource::canEdit($record)
                ? RecepcionEquipoResource::getUrl('edit', ['record' => $record])
                : RecepcionEquipoResource::getUrl('view', ['record' => $record]))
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
                TextColumn::make('asignacion.fecha_inicio')
                    ->label('Entregado el')
                    ->date('d/m/Y')
                    ->toggleable(),
                TextColumn::make('fecha')
                    ->label('Fecha de recepción')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('origen')
                    ->label('Origen')
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                FirmaEnOrigenActions::columnaEstado(EquipoFormularioPdfActions::resolverPdf()),
            ])
            ->filters([
                FirmaEnOrigenActions::filtroEstado('pdfs'),
                SelectFilter::make('origen')
                    ->label('Origen')
                    ->options(OrigenRecepcion::class),
            ])
            ->recordActions([
                ActionGroup::make([
                    ...EquipoFormularioPdfActions::make(EquipoFormularioPdfTipo::Recepcion),
                    ViewAction::make()->label('Ver'),
                    EditAction::make()->label('Editar'),
                    AccionesDocumentoDeAsignacion::eliminarRecepcion(AsignacionesEquipo::class),
                ])
                    ->label('Acciones')
                    ->icon(Heroicon::OutlinedEllipsisVertical)
                    ->color('info')
                    ->button()
                    ->tooltip('Acciones'),
            ]);
    }
}

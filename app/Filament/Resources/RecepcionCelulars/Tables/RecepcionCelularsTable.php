<?php

namespace App\Filament\Resources\RecepcionCelulars\Tables;

use App\Enums\CelularFormularioPdfTipo;
use App\Enums\OrigenRecepcion;
use App\Filament\Resources\Concerns\AccionesDocumentoDeAsignacion;
use App\Filament\Resources\Concerns\CelularFormularioPdfActions;
use App\Filament\Resources\Concerns\FirmaEnOrigenActions;
use App\Filament\Resources\RecepcionCelulars\RecepcionCelularResource;
use App\Models\RecepcionCelular;
use App\Services\Asignaciones\AsignacionesCelular;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RecepcionCelularsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['asignacion.usuario', 'asignacion.celular', 'asignacion.entrega']))
            ->recordUrl(fn (RecepcionCelular $record): string => RecepcionCelularResource::canEdit($record)
                ? RecepcionCelularResource::getUrl('edit', ['record' => $record])
                : RecepcionCelularResource::getUrl('view', ['record' => $record]))
            ->defaultSort('fecha', 'desc')
            ->striped()
            ->paginated([10, 25, 50])
            ->columns([
                TextColumn::make('asignacion.celular.etiqueta')
                    ->label('Celular')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('asignacion.celular', fn (Builder $celular): Builder => $celular
                        ->where('marca', 'ilike', "%{$search}%")
                        ->orWhere('modelo', 'ilike', "%{$search}%")
                        ->orWhere('imei', 'ilike', "%{$search}%")))
                    ->weight('medium')
                    ->icon(Heroicon::OutlinedDevicePhoneMobile)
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
                FirmaEnOrigenActions::columnaEstado(CelularFormularioPdfActions::resolverPdf()),
            ])
            ->filters([
                SelectFilter::make('origen')
                    ->label('Origen')
                    ->options(OrigenRecepcion::class),
                FirmaEnOrigenActions::filtroEstado('pdfs'),
            ])
            ->recordActions([
                ActionGroup::make([
                    ...CelularFormularioPdfActions::make(CelularFormularioPdfTipo::Recepcion),
                    ViewAction::make()->label('Ver'),
                    EditAction::make()->label('Editar'),
                    AccionesDocumentoDeAsignacion::eliminarRecepcion(AsignacionesCelular::class),
                ])
                    ->label('Acciones')
                    ->icon(Heroicon::OutlinedEllipsisVertical)
                    ->color('info')
                    ->button()
                    ->tooltip('Acciones'),
            ]);
    }
}

<?php

namespace App\Filament\Resources\EntregaCelulars\Tables;

use App\Enums\CelularFormularioPdfTipo;
use App\Filament\Resources\Concerns\AccionesDocumentoDeAsignacion;
use App\Filament\Resources\Concerns\CelularFormularioPdfActions;
use App\Filament\Resources\Concerns\FirmaEnOrigenActions;
use App\Filament\Resources\EntregaCelulars\EntregaCelularResource;
use App\Models\EntregaCelular;
use App\Services\Asignaciones\AsignacionesCelular;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EntregaCelularsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['asignacion.usuario', 'asignacion.celular', 'asignacion.recepcion']))
            ->recordUrl(fn (EntregaCelular $record): string => EntregaCelularResource::canEdit($record)
                ? EntregaCelularResource::getUrl('edit', ['record' => $record])
                : EntregaCelularResource::getUrl('view', ['record' => $record]))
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
                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                FirmaEnOrigenActions::columnaEstado(CelularFormularioPdfActions::resolverPdf()),
            ])
            ->filters([
                TernaryFilter::make('pendientes')
                    ->label('Recepción')
                    ->placeholder('Todas')
                    ->trueLabel('Pendientes (celular entregado)')
                    ->falseLabel('Recibidas')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereHas('asignacion', fn (Builder $q): Builder => $q->whereNull('fecha_fin')),
                        false: fn (Builder $query): Builder => $query->whereHas('asignacion', fn (Builder $q): Builder => $q->whereNotNull('fecha_fin')),
                    ),
                FirmaEnOrigenActions::filtroEstado('pdfs'),
            ])
            ->recordActions([
                ActionGroup::make([
                    ...CelularFormularioPdfActions::make(CelularFormularioPdfTipo::Entrega),
                    ViewAction::make()->label('Ver'),
                    EditAction::make()->label('Editar'),
                    AccionesDocumentoDeAsignacion::eliminarEntrega(AsignacionesCelular::class),
                ])
                    ->label('Acciones')
                    ->icon(Heroicon::OutlinedEllipsisVertical)
                    ->color('info')
                    ->button()
                    ->tooltip('Acciones'),
            ]);
    }
}

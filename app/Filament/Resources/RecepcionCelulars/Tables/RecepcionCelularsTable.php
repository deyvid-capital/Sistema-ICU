<?php

namespace App\Filament\Resources\RecepcionCelulars\Tables;

use App\Enums\CelularFormularioPdfTipo;
use App\Filament\Resources\Concerns\CelularFormularioPdfActions;
use App\Filament\Resources\Concerns\FirmaEnOrigenActions;
use App\Filament\Resources\RecepcionCelulars\RecepcionCelularResource;
use App\Models\RecepcionCelular;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RecepcionCelularsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(fn (RecepcionCelular $record): string => RecepcionCelularResource::getUrl('edit', ['record' => $record]))
            ->defaultSort('fecha', 'desc')
            ->striped()
            ->paginated([10, 25, 50])
            ->columns([
                TextColumn::make('asignacion.celular.etiqueta')
                    ->label('Celular')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('asignacion.celular', fn (Builder $celular): Builder => $celular
                        ->where('marca', 'ilike', "%{$search}%")
                        ->orWhere('modelo', 'ilike', "%{$search}%")
                        ->orWhereRaw('imeis::text ilike ?', ["%{$search}%"])))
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
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                FirmaEnOrigenActions::columnaEstado(CelularFormularioPdfActions::resolverPdf()),
            ])
            ->filters([
                FirmaEnOrigenActions::filtroEstado('pdfs'),
            ])
            ->recordActions([
                ActionGroup::make([
                    ...CelularFormularioPdfActions::make(CelularFormularioPdfTipo::Recepcion),
                    ViewAction::make()->label('Ver'),
                    EditAction::make()
                        ->label('Editar'),
                    DeleteAction::make()
                        ->label('Eliminar')
                        ->successNotificationTitle('Formulario de recepción eliminado correctamente'),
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
                        ->successNotificationTitle('Formularios de recepción eliminados correctamente'),
                ])
                    ->label('Acciones masivas'),
            ]);
    }
}

<?php

namespace App\Filament\Resources\Concerns;

use App\Filament\Resources\EntregaCelulars\EntregaCelularResource;
use App\Filament\Resources\EntregaEquipos\EntregaEquipoResource;
use App\Filament\Resources\RecepcionCelulars\RecepcionCelularResource;
use App\Filament\Resources\RecepcionEquipos\RecepcionEquipoResource;
use App\Models\AsigCelular;
use App\Models\AsignacionEquipo;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Historial de solo lectura de las asignaciones de un usuario, un equipo o un
 * celular: cada fila es «Entrega N° → Recepción N°». Las asignaciones ya no se
 * editan a mano; para cambiarlas se usa la entrega o la recepción.
 */
class TablaHistorialAsignaciones
{
    public const EQUIPO = 'equipo';

    public const CELULAR = 'celular';

    /**
     * @param  self::EQUIPO|self::CELULAR  $tipo
     */
    public static function configure(Table $table, string $tipo, bool $mostrarUsuario = true, bool $mostrarDispositivo = true): Table
    {
        $esEquipo = $tipo === self::EQUIPO;
        $entregas = $esEquipo ? EntregaEquipoResource::class : EntregaCelularResource::class;
        $recepciones = $esEquipo ? RecepcionEquipoResource::class : RecepcionCelularResource::class;

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['usuario', 'entrega', 'recepcion', $esEquipo ? 'equipo' : 'celular']))
            ->defaultSort('fecha_inicio', 'desc')
            ->striped()
            ->paginated([10, 25, 50])
            ->emptyStateHeading('Sin entregas registradas')
            ->emptyStateDescription('Las entregas se registran desde el menú «Entregas de '.$tipo.'».')
            ->columns([
                TextColumn::make($esEquipo ? 'service_tag' : 'celular.modelo')
                    ->label($esEquipo ? 'Equipo' : 'Celular')
                    ->formatStateUsing(fn (Model $record): string => $esEquipo
                        ? 'S.T.: '.$record->service_tag
                        : ($record->celular?->etiqueta ?? '—'))
                    ->icon($esEquipo ? Heroicon::OutlinedComputerDesktop : Heroicon::OutlinedDevicePhoneMobile)
                    ->searchable($esEquipo ? ['service_tag'] : false)
                    ->visible($mostrarDispositivo),
                TextColumn::make('usuario.name')
                    ->label('Usuario')
                    ->searchable()
                    ->visible($mostrarUsuario),
                TextColumn::make('entrega.numero')
                    ->label('Entrega')
                    ->prefix('N° ')
                    ->color('primary')
                    ->url(fn (Model $record): ?string => $record->entrega
                        ? $entregas::getUrl('view', ['record' => $record->entrega])
                        : null)
                    ->placeholder('—'),
                TextColumn::make('fecha_inicio')
                    ->label('Fecha de alta')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('recepcion.numero')
                    ->label('Recepción')
                    ->prefix('N° ')
                    ->color('primary')
                    ->url(fn (Model $record): ?string => $record->recepcion
                        ? $recepciones::getUrl('view', ['record' => $record->recepcion])
                        : null)
                    ->placeholder('Pendiente'),
                TextColumn::make('fecha_fin')
                    ->label('Fecha de baja')
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('recepcion.origen')
                    ->label('Origen de la recepción')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('—'),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->state(fn (AsignacionEquipo|AsigCelular $record): string => $record->estaActiva() ? 'Entregado' : 'Recibido')
                    ->color(fn (string $state): string => $state === 'Entregado' ? 'success' : 'gray'),
            ])
            ->filters([
                TernaryFilter::make('activas')
                    ->label('Estado')
                    ->placeholder('Todas')
                    ->trueLabel('Entregadas (sin recepción)')
                    ->falseLabel('Recibidas')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNull('fecha_fin'),
                        false: fn (Builder $query): Builder => $query->whereNotNull('fecha_fin'),
                    ),
            ])
            ->headerActions([
                Action::make('registrarEntrega')
                    ->label('Registrar entrega')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->url($entregas::getUrl('create'))
                    ->visible(fn (): bool => $entregas::canCreate()),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}

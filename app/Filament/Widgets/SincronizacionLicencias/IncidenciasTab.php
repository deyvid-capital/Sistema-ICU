<?php

namespace App\Filament\Widgets\SincronizacionLicencias;

use App\Enums\GravedadIncidenciaGraph;
use App\Enums\TipoIncidenciaGraph;
use App\Models\GraphSyncIncidencia;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Casos de la corrida (menos los usuarios sin ficha, que tienen su pestaña).
 */
class IncidenciasTab extends PestanaSincronizacion
{
    public static function getEtiqueta(): string
    {
        return 'Incidencias';
    }

    public static function getIcono(): Heroicon
    {
        return Heroicon::OutlinedExclamationTriangle;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(null)
            ->query(fn () => GraphSyncIncidencia::query()
                ->where('graph_sync_run_id', $this->corridaId)
                ->where('tipo', '!=', TipoIncidenciaGraph::UsuarioSinFicha))
            ->defaultSort('id')
            ->paginated([10, 25, 50])
            ->emptyStateHeading('Sin incidencias')
            ->emptyStateDescription('Esta corrida no dejó casos para revisar.')
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle)
            ->columns([
                TextColumn::make('gravedad')
                    ->label('Gravedad')
                    ->badge(),
                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('identificador')
                    ->label('Identificador')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('mensaje')
                    ->label('Mensaje')
                    ->wrap(),
                IconColumn::make('corrida_continuo')
                    ->label('La corrida siguió')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('gravedad')
                    ->label('Gravedad')
                    ->options(GravedadIncidenciaGraph::class),
                SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options(collect(TipoIncidenciaGraph::cases())
                        ->reject(fn (TipoIncidenciaGraph $tipo): bool => $tipo === TipoIncidenciaGraph::UsuarioSinFicha)
                        ->mapWithKeys(fn (TipoIncidenciaGraph $tipo): array => [$tipo->value => $tipo->getLabel()])
                        ->all()),
            ]);
    }
}

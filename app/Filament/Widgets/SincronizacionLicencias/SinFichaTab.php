<?php

namespace App\Filament\Widgets\SincronizacionLicencias;

use App\Enums\TipoIncidenciaGraph;
use App\Filament\Resources\Users\UserResource;
use App\Models\GraphSyncIncidencia;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Cuentas de Microsoft que no tienen ficha en ICU: sirve para dar el alta y
 * volver a sincronizar.
 */
class SinFichaTab extends PestanaSincronizacion
{
    public static function getEtiqueta(): string
    {
        return 'Sin ficha en ICU';
    }

    public static function getIcono(): Heroicon
    {
        return Heroicon::OutlinedUserMinus;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(null)
            ->query(fn () => GraphSyncIncidencia::query()
                ->where('graph_sync_run_id', $this->corridaId)
                ->where('tipo', TipoIncidenciaGraph::UsuarioSinFicha))
            ->defaultSort('identificador')
            ->paginated([10, 25, 50])
            ->emptyStateHeading('Todas las cuentas tienen ficha')
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle)
            ->columns([
                TextColumn::make('nombre')
                    ->label('Nombre en Microsoft')
                    ->state(fn (GraphSyncIncidencia $record): ?string => $record->detalle['nombre'] ?? null)
                    ->placeholder('—'),
                TextColumn::make('identificador')
                    ->label('Correo')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('licencias')
                    ->label('Licencias en Microsoft')
                    ->state(fn (GraphSyncIncidencia $record): array => $record->detalle['licencias'] ?? [])
                    ->badge()
                    ->color('info')
                    ->placeholder('Sin licencias'),
            ])
            ->headerActions([
                Action::make('altaUsuario')
                    ->label('Dar de alta un usuario')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->url(fn (): string => UserResource::getUrl('create'))
                    ->visible(fn (): bool => UserResource::canCreate()),
            ]);
    }
}

<?php

namespace App\Filament\Widgets\SincronizacionLicencias;

use App\Models\GraphSyncRun;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Corridas anteriores. «Ver resumen» muestra esa corrida arriba en la página.
 */
class HistorialTab extends PestanaSincronizacion
{
    public static function getEtiqueta(): string
    {
        return 'Historial';
    }

    public static function getIcono(): Heroicon
    {
        return Heroicon::OutlinedClock;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(null)
            ->query(fn () => GraphSyncRun::query()->with('disparadaPor'))
            ->defaultSort('id', 'desc')
            ->paginated([10, 25, 50])
            ->emptyStateHeading('Todavía no hay sincronizaciones')
            ->recordClasses(fn (GraphSyncRun $record): ?string => $record->getKey() === $this->corridaId ? 'bg-primary-50 dark:bg-primary-950/30' : null)
            ->columns([
                TextColumn::make('id')
                    ->label('#'),
                TextColumn::make('iniciada_en')
                    ->label('Inicio')
                    ->dateTime('d/m/Y H:i', config('app.display_timezone')),
                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge(),
                TextColumn::make('duracion_segundos')
                    ->label('Duración')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : gmdate($state >= 3600 ? 'H:i:s' : 'i:s', $state))
                    ->placeholder('—'),
                TextColumn::make('disparadaPor.name')
                    ->label('Lanzada por')
                    ->placeholder('Programador'),
            ])
            ->recordActions([
                Action::make('verResumen')
                    ->label('Ver resumen')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->action(fn (GraphSyncRun $record) => $this->dispatch('corrida-seleccionada', id: $record->getKey())),
            ]);
    }
}

<?php

namespace App\Filament\Widgets\SincronizacionLicencias;

use App\Enums\OrigenLicencia;
use App\Filament\Resources\Licencias\LicenciaResource;
use App\Models\Licencia;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Licencias de Microsoft cuyo nombre sigue siendo el código técnico.
 */
class LicenciasNuevasTab extends PestanaSincronizacion
{
    public static function getEtiqueta(): string
    {
        return 'Licencias nuevas';
    }

    public static function getIcono(): Heroicon
    {
        return Heroicon::OutlinedSparkles;
    }

    /**
     * @return Builder<Licencia>
     */
    public static function consulta(): Builder
    {
        return Licencia::query()
            ->where('origen', OrigenLicencia::Graph)
            ->where('nombre_editado', false)
            ->whereColumn('nombre_licencia', 'sku_part_number');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(null)
            ->query(fn (): Builder => static::consulta())
            ->defaultSort('sku_part_number')
            ->paginated([10, 25, 50])
            ->emptyStateHeading('No hay licencias por nombrar')
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle)
            ->columns([
                TextColumn::make('sku_part_number')
                    ->label('Código técnico')
                    ->fontFamily('mono')
                    ->searchable(),
                TextColumn::make('consumidas')
                    ->label('Consumidas / total')
                    ->state(fn (Licencia $record): string => "{$record->consumidas} / {$record->total_licencias}"),
                TextColumn::make('estado_graph')
                    ->label('Estado en Microsoft')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'Enabled' ? 'success' : 'warning'),
            ])
            ->recordActions([
                Action::make('nombrar')
                    ->label('Poner nombre')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->visible(fn (Licencia $record): bool => LicenciaResource::canEdit($record))
                    ->schema([
                        TextInput::make('nombre_licencia')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(150)
                            ->unique(Licencia::class, 'nombre_licencia', ignoreRecord: true),
                    ])
                    ->fillForm(fn (Licencia $record): array => ['nombre_licencia' => $record->nombre_licencia])
                    ->action(function (Licencia $record, array $data): void {
                        $record->update(['nombre_licencia' => $data['nombre_licencia']]);

                        Notification::make()->success()->title('Nombre guardado')->send();
                    }),
            ]);
    }
}

<?php

namespace App\Filament\Resources\Licencias\Schemas;

use App\Filament\Resources\Concerns\HasRegistroInfolistSection;
use App\Models\Licencia;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

class LicenciaInfolist
{
    use HasRegistroInfolistSection;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Datos de la licencia')
                    ->description('Stock y estado de la licencia de software.')
                    ->icon(Heroicon::OutlinedKey)
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextEntry::make('nombre_licencia')
                            ->label('Nombre de la licencia')
                            ->icon(Heroicon::OutlinedKey)
                            ->weight(FontWeight::Bold)
                            ->placeholder('—'),
                        TextEntry::make('origen')
                            ->label('Origen')
                            ->badge(),
                        TextEntry::make('categoria')
                            ->label('Categoría')
                            ->badge()
                            ->color('info')
                            ->placeholder('—'),
                        TextEntry::make('total_licencias')
                            ->label('Total disponibles')
                            ->numeric(),
                        TextEntry::make('asignadas')
                            ->label('Asignadas')
                            ->state(fn (Licencia $record): int => $record->asignadasParaMostrar())
                            ->helperText(fn (Licencia $record): ?string => $record->esDeGraph()
                                ? "Según Microsoft. Asignaciones en ICU: {$record->asignadas}"
                                : null)
                            ->color(fn (Licencia $record): string => $record->asignadasParaMostrar() >= $record->total_licencias
                                ? 'danger'
                                : 'success'),
                        TextEntry::make('disponibles')
                            ->label('Disponibles')
                            ->state(fn (Licencia $record): int => $record->disponiblesParaMostrar()),
                        IconEntry::make('estado')
                            ->label('Activa')
                            ->boolean(),
                        TextEntry::make('descripcion')
                            ->label('Descripción')
                            ->placeholder('Sin descripción')
                            ->columnSpanFull(),
                    ]),
                Section::make('Microsoft 365')
                    ->description('Datos que informa Microsoft en cada sincronización.')
                    ->icon(Heroicon::OutlinedCloud)
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 3])
                    ->visible(fn (Licencia $record): bool => $record->esDeGraph())
                    ->schema([
                        TextEntry::make('sku_part_number')
                            ->label('Código técnico')
                            ->fontFamily('mono'),
                        TextEntry::make('consumidas')
                            ->label('Consumidas / total')
                            ->state(fn (Licencia $record): string => "{$record->consumidas} / {$record->total_licencias}"),
                        TextEntry::make('estado_graph')
                            ->label('Estado en Microsoft')
                            ->badge()
                            ->color(fn (?string $state): string => $state === 'Enabled' ? 'success' : 'warning'),
                        TextEntry::make('suspendidas')
                            ->label('Suspendidas'),
                        TextEntry::make('en_advertencia')
                            ->label('En advertencia'),
                        TextEntry::make('bloqueadas')
                            ->label('Bloqueadas'),
                        TextEntry::make('aplica_a')
                            ->label('Aplica a')
                            ->placeholder('—'),
                        TextEntry::make('last_seen_at')
                            ->label('Última vez vista')
                            ->dateTime('d/m/Y H:i', config('app.display_timezone'))
                            ->placeholder('—'),
                        TextEntry::make('graph_sku_id')
                            ->label('skuId')
                            ->fontFamily('mono')
                            ->copyable(),
                    ]),
                static::registroInfolistSection(withDeletedAt: false),
            ]);
    }
}

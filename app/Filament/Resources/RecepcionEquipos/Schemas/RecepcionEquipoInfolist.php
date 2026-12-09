<?php

namespace App\Filament\Resources\RecepcionEquipos\Schemas;

use App\Enums\AccesorioEquipo;
use App\Filament\Resources\Concerns\HasRegistroInfolistSection;
use App\Filament\Resources\EntregaEquipos\EntregaEquipoResource;
use App\Models\RecepcionEquipo;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class RecepcionEquipoInfolist
{
    use HasRegistroInfolistSection;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Formulario de recepción de equipo')
                    ->description('La fecha de recepción es la fecha de baja de la asignación.')
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextEntry::make('asignacion.service_tag')
                            ->label('Equipo')
                            ->prefix('S.T.: ')
                            ->icon(Heroicon::OutlinedComputerDesktop)
                            ->placeholder('—'),
                        TextEntry::make('asignacion.usuario.name')
                            ->label('Usuario')
                            ->icon(Heroicon::OutlinedUser)
                            ->placeholder('—'),
                        TextEntry::make('asignacion.entrega.numero')
                            ->label('Entrega')
                            ->formatStateUsing(fn (string $state, RecepcionEquipo $record): string => "N° {$state} del ".$record->asignacion->entrega->fecha->format('d/m/Y'))
                            ->url(fn (RecepcionEquipo $record): ?string => $record->asignacion?->entrega
                                ? EntregaEquipoResource::getUrl('view', ['record' => $record->asignacion->entrega])
                                : null)
                            ->color('primary')
                            ->icon(Heroicon::OutlinedArrowUpTray)
                            ->placeholder('—'),
                        TextEntry::make('origen')
                            ->label('Origen')
                            ->badge(),
                        TextEntry::make('numero')
                            ->label('Número de formulario')
                            ->icon(Heroicon::OutlinedHashtag)
                            ->placeholder('—'),
                        TextEntry::make('fecha')
                            ->label('Fecha de recepción')
                            ->icon(Heroicon::OutlinedCalendarDays)
                            ->date('d/m/Y')
                            ->placeholder('—'),
                        TextEntry::make('accesorios')
                            ->label('Accesorios devueltos')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => AccesorioEquipo::tryFrom($state)?->getLabel() ?? $state)
                            ->placeholder('Ninguno'),
                        TextEntry::make('accesorios_faltantes')
                            ->label('Accesorios no devueltos')
                            ->state(fn (RecepcionEquipo $record): array => array_map(fn (AccesorioEquipo $a): string => $a->getLabel(), $record->accesoriosFaltantes()))
                            ->badge()
                            ->color('danger')
                            ->visible(fn (RecepcionEquipo $record): bool => $record->accesoriosFaltantes() !== []),
                        TextEntry::make('observaciones')
                            ->label('Observaciones')
                            ->placeholder('Sin observaciones')
                            ->columnSpanFull(),
                    ]),
                static::registroInfolistSection(),
            ]);
    }
}

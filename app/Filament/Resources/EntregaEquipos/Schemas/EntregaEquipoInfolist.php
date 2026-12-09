<?php

namespace App\Filament\Resources\EntregaEquipos\Schemas;

use App\Enums\AccesorioEquipo;
use App\Filament\Resources\Concerns\HasRegistroInfolistSection;
use App\Filament\Resources\RecepcionEquipos\RecepcionEquipoResource;
use App\Models\EntregaEquipo;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class EntregaEquipoInfolist
{
    use HasRegistroInfolistSection;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Formulario de entrega de equipo')
                    ->description('La fecha de entrega es la fecha de alta de la asignación.')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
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
                        TextEntry::make('numero')
                            ->label('Número de formulario')
                            ->icon(Heroicon::OutlinedHashtag)
                            ->placeholder('—'),
                        TextEntry::make('fecha')
                            ->label('Fecha de entrega')
                            ->icon(Heroicon::OutlinedCalendarDays)
                            ->date('d/m/Y')
                            ->placeholder('—'),
                        TextEntry::make('accesorios')
                            ->label('Accesorios entregados')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => AccesorioEquipo::tryFrom($state)?->getLabel() ?? $state)
                            ->placeholder('Ninguno'),
                        TextEntry::make('asignacion.recepcion.numero')
                            ->label('Recepción')
                            ->formatStateUsing(fn (string $state, EntregaEquipo $record): string => "N° {$state} del ".$record->asignacion->recepcion->fecha->format('d/m/Y'))
                            ->url(fn (EntregaEquipo $record): ?string => $record->asignacion?->recepcion
                                ? RecepcionEquipoResource::getUrl('view', ['record' => $record->asignacion->recepcion])
                                : null)
                            ->color('primary')
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->placeholder('Pendiente: el equipo sigue entregado'),
                        TextEntry::make('observaciones')
                            ->label('Observaciones')
                            ->placeholder('Sin observaciones')
                            ->columnSpanFull(),
                        TextEntry::make('nota')
                            ->label('Nota')
                            ->html()
                            ->placeholder('Sin nota')
                            ->columnSpanFull(),
                    ]),
                static::registroInfolistSection(),
            ]);
    }
}

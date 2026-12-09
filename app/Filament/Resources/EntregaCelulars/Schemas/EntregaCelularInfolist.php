<?php

namespace App\Filament\Resources\EntregaCelulars\Schemas;

use App\Filament\Resources\Concerns\HasRegistroInfolistSection;
use App\Filament\Resources\RecepcionCelulars\RecepcionCelularResource;
use App\Models\EntregaCelular;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class EntregaCelularInfolist
{
    use HasRegistroInfolistSection;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Formulario de entrega de celular')
                    ->description('La fecha de entrega es la fecha de alta de la asignación.')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextEntry::make('asignacion.usuario.name')
                            ->label('Usuario')
                            ->icon(Heroicon::OutlinedUser)
                            ->placeholder('—'),
                        TextEntry::make('asignacion.celular.etiqueta')
                            ->label('Celular')
                            ->icon(Heroicon::OutlinedDevicePhoneMobile)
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
                        TextEntry::make('asignacion.recepcion.numero')
                            ->label('Recepción')
                            ->formatStateUsing(fn (string $state, EntregaCelular $record): string => "N° {$state} del ".$record->asignacion->recepcion->fecha->format('d/m/Y'))
                            ->url(fn (EntregaCelular $record): ?string => $record->asignacion?->recepcion
                                ? RecepcionCelularResource::getUrl('view', ['record' => $record->asignacion->recepcion])
                                : null)
                            ->color('primary')
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->placeholder('Pendiente: el celular sigue entregado'),
                        TextEntry::make('observaciones')
                            ->label('Observaciones')
                            ->placeholder('Sin observaciones')
                            ->columnSpanFull(),
                        TextEntry::make('nota')
                            ->label('Nota')
                            ->placeholder('Sin nota')
                            ->columnSpanFull(),
                    ]),
                static::registroInfolistSection(),
            ]);
    }
}

<?php

namespace App\Filament\Resources\RecepcionCelulars\Schemas;

use App\Filament\Resources\Concerns\HasRegistroInfolistSection;
use App\Filament\Resources\EntregaCelulars\EntregaCelularResource;
use App\Models\RecepcionCelular;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class RecepcionCelularInfolist
{
    use HasRegistroInfolistSection;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Formulario de recepción de celular')
                    ->description('La fecha de recepción es la fecha de baja de la asignación.')
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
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
                            ->label('Fecha de recepción')
                            ->icon(Heroicon::OutlinedCalendarDays)
                            ->date('d/m/Y')
                            ->placeholder('—'),
                        TextEntry::make('asignacion.entrega.numero')
                            ->label('Entrega')
                            ->formatStateUsing(fn (string $state, RecepcionCelular $record): string => "N° {$state} del ".$record->asignacion->entrega->fecha->format('d/m/Y'))
                            ->url(fn (RecepcionCelular $record): ?string => $record->asignacion?->entrega
                                ? EntregaCelularResource::getUrl('view', ['record' => $record->asignacion->entrega])
                                : null)
                            ->color('primary')
                            ->icon(Heroicon::OutlinedArrowUpTray)
                            ->placeholder('—'),
                        TextEntry::make('origen')
                            ->label('Origen')
                            ->badge(),
                        TextEntry::make('nota')
                            ->label('Nota')
                            ->placeholder('Sin nota')
                            ->columnSpanFull(),
                    ]),
                static::registroInfolistSection(),
            ]);
    }
}

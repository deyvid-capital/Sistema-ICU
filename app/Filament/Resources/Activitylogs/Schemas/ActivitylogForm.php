<?php

declare(strict_types=1);

namespace App\Filament\Resources\Activitylogs\Schemas;

use App\Filament\Resources\Activitylogs\ActivitylogResource;
use App\Support\Auditoria\EtiquetasActividad;
use Filament\Actions\Action;
use Filament\Forms\Components\KeyValue;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Rmsramos\Activitylog\ActivitylogPlugin;
use Rmsramos\Activitylog\Helpers\ActivityChanges;
use Spatie\Activitylog\Models\Activity;

/**
 * Detalle de un registro de actividad. Sustituye al del paquete, que pone
 * Mayúsculas En Cada Palabra, muestra la descripción en inglés («updated») y
 * rotula «Editar» un botón que solo abre el registro afectado.
 */
class ActivitylogForm
{
    /**
     * Descripciones que el paquete guarda con el nombre del evento en inglés.
     *
     * @var list<string>
     */
    private const EVENTOS_DE_MODELO = ['created', 'updated', 'deleted', 'restored'];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Flex::make([
                    Section::make([
                        TextEntry::make('causer_id')
                            ->label('Usuario')
                            ->state(fn (Activity $record): string => $record->causer?->name ?? '-'),
                        TextEntry::make('subject_type')
                            ->label('Registro afectado')
                            ->state(fn (Activity $record): string => EtiquetasActividad::sujeto($record->subject_type, $record->subject_id)),
                        TextEntry::make('description')
                            ->label('Descripción')
                            ->state(fn (Activity $record): string => self::descripcion($record))
                            ->columnSpanFull(),
                    ])->columns(2),
                    Section::make([
                        TextEntry::make('log_name')
                            ->label('Tipo')
                            ->state(fn (Activity $record): string => EtiquetasActividad::dominio($record->log_name)),
                        TextEntry::make('event')
                            ->label('Evento')
                            ->badge()
                            ->color(fn (Activity $record): string => EtiquetasActividad::colorDeEvento($record->event))
                            ->state(fn (Activity $record): string => EtiquetasActividad::evento($record->event)),
                        TextEntry::make('created_at')
                            ->label('Fecha')
                            ->state(fn (Activity $record): string => $record->created_at === null
                                ? '-'
                                : ActivitylogPlugin::get()->getDateParser()($record->created_at)
                                    ->format(ActivitylogPlugin::get()->getDatetimeFormat())),
                    ])->grow(false),
                ])->from('md'),

                Section::make('Cambios')
                    ->headerActions([
                        Action::make('verRegistro')
                            ->label('Ver registro afectado')
                            ->icon(Heroicon::OutlinedEye)
                            ->color('gray')
                            ->url(fn (Activity $record): ?string => ActivitylogResource::getResourceUrl($record))
                            ->authorize(fn (Activity $record): bool => ActivitylogResource::canViewResource($record)),
                    ])
                    ->columns()
                    ->visible(fn (?Model $record): bool => $record instanceof Activity && ActivityChanges::hasVisibleDetails($record))
                    ->schema(fn (?Model $record): array => $record instanceof Activity ? self::cambios($record) : []),
            ])
            ->columns(1);
    }

    /**
     * @return array<int, KeyValue>
     */
    private static function cambios(Activity $record): array
    {
        if (! ActivityChanges::hasVisibleDetails($record)) {
            return [];
        }

        $propiedades = ActivityChanges::customProperties($record);
        $cambios = ActivityChanges::changes($record);
        $schema = [];

        if ($propiedades !== []) {
            $schema[] = self::tabla('properties', 'Datos del evento', $propiedades)->columnSpanFull();
        }

        if ($cambios['old']) {
            $schema[] = self::tabla('old', 'Anterior', $cambios['old']);
        }

        if ($cambios['attributes']) {
            $schema[] = self::tabla('attributes', 'Nuevo', $cambios['attributes']);
        }

        return $schema;
    }

    /**
     * @param  array<string, mixed>  $valores
     */
    private static function tabla(string $nombre, string $etiqueta, array $valores): KeyValue
    {
        return KeyValue::make($nombre)
            ->label($etiqueta)
            ->keyLabel('Campo')
            ->valueLabel('Valor')
            ->afterStateHydrated(fn (KeyValue $component) => $component->state(collect(ActivitylogResource::flattenArrayForKeyValue($valores))
                ->mapWithKeys(fn (mixed $valor, string $clave): array => [Str::ucfirst(EtiquetasActividad::campo($clave)) => $valor])
                ->all()))
            ->disabled();
    }

    private static function descripcion(Activity $record): string
    {
        $descripcion = (string) $record->description;

        if (in_array($descripcion, self::EVENTOS_DE_MODELO, true)) {
            return EtiquetasActividad::evento($descripcion);
        }

        return filled($descripcion) ? $descripcion : '-';
    }
}

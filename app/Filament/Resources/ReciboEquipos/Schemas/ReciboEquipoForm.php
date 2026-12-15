<?php

namespace App\Filament\Resources\ReciboEquipos\Schemas;

use App\Models\Equipo;
use App\Models\ReciboEquipo;
use App\Rules\NotTrashed;
use App\Services\Archivos\ArchivosService;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ReciboEquipoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Recibo de equipo')
                    ->description('Registra la factura o recibo de compra y asígnalo a uno o varios equipos.')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('equipos')
                                    ->label('Equipos')
                                    ->relationship(
                                        name: 'equipos',
                                        titleAttribute: 'service_tag',
                                        modifyQueryUsing: function (Builder $query, ?ReciboEquipo $record): Builder {
                                            return self::equiposDisponiblesQuery($query, $record);
                                        },
                                    )
                                    ->getOptionLabelFromRecordUsing(
                                        fn (Equipo $record): string => trim("{$record->service_tag} — {$record->nombre_equipo}")
                                    )
                                    ->searchable(['service_tag', 'nombre_equipo'])
                                    ->preload()
                                    ->multiple()
                                    ->required()
                                    ->rule(function (?ReciboEquipo $record): Closure {
                                        return function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                            $rule = new NotTrashed(Equipo::class);

                                            foreach (Arr::wrap($value) as $serviceTag) {
                                                $rule->validate($attribute, $serviceTag, $fail);
                                            }

                                            // Un equipo tiene un solo recibo: no se roba el de otro recibo.
                                            $ocupados = Equipo::query()
                                                ->whereIn('service_tag', Arr::wrap($value))
                                                ->whereNotNull('recibo_equipo_id')
                                                ->when($record?->getKey(), fn (Builder $query, mixed $id): Builder => $query->where('recibo_equipo_id', '!=', $id))
                                                ->pluck('service_tag');

                                            if ($ocupados->isNotEmpty()) {
                                                $fail('Ya tienen otro recibo: '.$ocupados->implode(', ').'.');
                                            }
                                        };
                                    })
                                    // Filament HasMany Select usa getLocalKeyName() (= id del recibo)
                                    // en el whereIn sobre equipos; la PK real es service_tag.
                                    ->loadStateFromRelationshipsUsing(function (Select $component, ?ReciboEquipo $record): void {
                                        if ($record === null) {
                                            $component->state([]);

                                            return;
                                        }

                                        $component->state(
                                            $record->equipos()
                                                ->orderBy('service_tag')
                                                ->pluck('service_tag')
                                                ->all(),
                                        );
                                    })
                                    ->saveRelationshipsUsing(function (Select $component, ReciboEquipo $record): void {
                                        self::syncEquipos($record, Arr::wrap($component->getState()));
                                    })
                                    ->columnSpanFull(),
                                DatePicker::make('fecha')
                                    ->label('Fecha')
                                    ->default(now())
                                    ->required()
                                    ->live(),
                                FileUpload::make('url')
                                    ->label('Documento del recibo')
                                    ->disk(fn (): string => ReciboEquipo::documentDisk())
                                    ->directory(fn (): string => ReciboEquipo::documentDirectory())
                                    ->visibility(fn (): string => app(ArchivosService::class)->visibilidad())
                                    ->acceptedFileTypes(['application/pdf'])
                                    ->maxSize(fn (): int => app(ArchivosService::class)->maxPdfKb())
                                    ->downloadable()
                                    ->openable()
                                    ->getUploadedFileNameForStorageUsing(
                                        fn (TemporaryUploadedFile $file, Get $get, ?ReciboEquipo $record): string => self::buildStoredDocumentFilename(
                                            $get('fecha'),
                                            self::resolveFilenamePrefix($get, $record),
                                        ),
                                    )
                                    ->required()
                                    ->columnSpanFull(),
                                Textarea::make('observaciones')
                                    ->label('Observaciones')
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    /**
     * Equipos libres o ya asociados al recibo en edición.
     */
    public static function equiposDisponiblesQuery(Builder $query, ?ReciboEquipo $record = null): Builder
    {
        return $query->where(function (Builder $inner) use ($record): void {
            $inner->whereNull('recibo_equipo_id');

            if ($record?->getKey()) {
                $inner->orWhere('recibo_equipo_id', $record->getKey());
            }
        });
    }

    /**
     * Sincroniza service tags seleccionados con el recibo (PK de equipo ≠ id).
     *
     * Se guarda equipo por equipo (no con update masivo) para que cada cambio
     * quede en el registro de actividad del equipo.
     *
     * @param  list<string>  $serviceTags
     */
    public static function syncEquipos(ReciboEquipo $recibo, array $serviceTags): void
    {
        $serviceTags = array_values(array_unique(array_filter(
            array_map('strval', $serviceTags),
            fn (string $tag): bool => filled($tag),
        )));

        DB::transaction(function () use ($recibo, $serviceTags): void {
            Equipo::query()
                ->where('recibo_equipo_id', $recibo->getKey())
                ->whereNotIn('service_tag', $serviceTags)
                ->get()
                ->each(fn (Equipo $equipo): bool => $equipo->update(['recibo_equipo_id' => null]));

            Equipo::query()
                ->whereIn('service_tag', $serviceTags)
                ->whereNull('recibo_equipo_id')
                ->get()
                ->each(fn (Equipo $equipo): bool => $equipo->update(['recibo_equipo_id' => $recibo->getKey()]));
        });

        $recibo->unsetRelation('equipos');
    }

    /**
     * Prefijo del PDF: primer service tag seleccionado o un fallback genérico.
     */
    public static function resolveFilenamePrefix(
        Get $get,
        ?ReciboEquipo $record = null,
    ): string {
        $equipos = $get('equipos');

        if (is_array($equipos) && filled($equipos[0] ?? null)) {
            return (string) $equipos[0];
        }

        if (is_string($equipos) && filled($equipos)) {
            return $equipos;
        }

        $primerEquipo = $record?->equipos()->orderBy('service_tag')->value('service_tag');

        if (filled($primerEquipo)) {
            return (string) $primerEquipo;
        }

        return 'recibo';
    }

    public static function buildStoredDocumentFilename(mixed $fecha = null, ?string $prefix = null): string
    {
        $fechaFormateada = filled($fecha)
            ? Carbon::parse($fecha)->format('Y-m-d')
            : now()->format('Y-m-d');

        $sanitized = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($prefix ?: 'recibo'));
        $sanitized = filled($sanitized) ? $sanitized : 'recibo';

        return "{$sanitized}_{$fechaFormateada}_".Str::lower(Str::random(6)).'.pdf';
    }
}

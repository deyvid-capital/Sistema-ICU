<?php

namespace App\Filament\Resources\EntregaEquipos\Schemas;

use App\Enums\AccesorioEquipo;
use App\Enums\EstadoEquipo;
use App\Filament\Forms\Selectores;
use App\Filament\Resources\Concerns\CamposDeAsignacion;
use App\Filament\Resources\Concerns\ConfiguresFormularioEquipoNumeroField;
use App\Models\EntregaEquipo;
use App\Services\Asignaciones\AsignacionesEquipo;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Entrega de un equipo: un solo formulario que abre la asignación.
 * El equipo y el usuario se eligen al crear y ya no se cambian.
 */
class EntregaEquipoForm
{
    use ConfiguresFormularioEquipoNumeroField;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Formulario de entrega')
                    ->description('Al guardar, el equipo queda asignado al usuario desde la fecha de entrega.')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                CamposDeAsignacion::usuario(AsignacionesEquipo::class),
                                Selectores::equipo(
                                    modifyQueryUsing: fn (Builder $query, ?Model $record): Builder => $record === null
                                        ? $query->where('estado', EstadoEquipo::SinAsignar)
                                        : $query->withTrashed(),
                                )
                                    ->required()
                                    ->helperText(fn (?Model $record): ?string => $record === null
                                        ? 'Solo se listan equipos «Sin asignar». Busca por service tag o nombre.'
                                        : null)
                                    ->disabledOn('edit')
                                    ->dehydrated(fn (?Model $record): bool => $record === null)
                                    ->live()
                                    ->rule(
                                        fn (): Closure => CamposDeAsignacion::regla(fn (mixed $valor): ?string => app(AsignacionesEquipo::class)->errorDispositivo($valor)),
                                        fn (?Model $record): bool => $record === null,
                                    ),
                                static::formularioEquipoNumeroField(EntregaEquipo::class, 'entregas_equipos'),
                                CamposDeAsignacion::fechaEntrega(
                                    AsignacionesEquipo::class,
                                    static::syncFormularioEquipoNumeroOnFechaChange(EntregaEquipo::class),
                                ),
                                CheckboxList::make('accesorios')
                                    ->label('Accesorios entregados')
                                    ->options(AccesorioEquipo::class)
                                    ->default([])
                                    ->columns(3)
                                    ->columnSpanFull(),
                                Textarea::make('observaciones')
                                    ->label('Observaciones')
                                    ->nullable()
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->helperText('Máximo 500 caracteres')
                                    ->columnSpanFull(),
                                RichEditor::make('nota')
                                    ->label('Nota')
                                    ->columnSpanFull()
                                    ->toolbarButtons([
                                        ['bold', 'italic', 'underline', 'strike', 'link'],
                                        ['h2', 'h3'],
                                        ['bulletList', 'orderedList'],
                                        ['undo', 'redo'],
                                    ])
                                    ->default(
                                        '<p><strong>1. Responsabilidad del Usuario:
                                        </strong> Cada usuario es responsable de los
                                        </p><p>equipos y accesorios que se les ha asignado. Esto incluye su uso
                                        </p><p>adecuado y su mantenimiento en buen estado.
                                        </p><p><strong>2. Cuidado del Equipo:
                                        </strong> Se espera que todos los usuarios manejen los
                                        </p><p>equipos y accesorios con cuidado y diligencia. Eviten exponer los equipos
                                        </p><p>a condiciones que puedan causar daños, como humedad, calor extremo o
                                        </p><p>golpes.</p><p><strong>3. Extravío o Deterioro:
                                        </strong> En caso de extravío o deterioro del equipo
                                        </p><p>debido a negligencia o mal uso, el usuario será responsable de asumir el
                                        </p><p>costo de reparación o reemplazo del mismo</p>'
                                    )
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}

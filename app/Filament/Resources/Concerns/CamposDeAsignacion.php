<?php

namespace App\Filament\Resources\Concerns;

use App\Filament\Forms\Components\CrudSelect;
use App\Filament\Forms\Selectores;
use App\Services\Asignaciones\GestorAsignaciones;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Campos comunes de los formularios de entrega y recepción. Validan con las
 * mismas reglas del gestor, así el error aparece bajo el campo antes de guardar.
 */
class CamposDeAsignacion
{
    /**
     * Usuario que recibe el dispositivo. Al editar se muestra pero no se cambia.
     *
     * @param  class-string<GestorAsignaciones>  $gestor
     */
    public static function usuario(string $gestor): CrudSelect
    {
        return Selectores::usuario(
            modifyQueryUsing: fn (Builder $query, ?Model $record): Builder => $record === null
                ? $query
                : $query->withTrashed(),
        )
            ->required()
            ->disabledOn('edit')
            ->dehydrated(fn (?Model $record): bool => $record === null)
            ->rule(
                fn (): Closure => self::regla(fn (mixed $valor): ?string => app($gestor)->errorUsuario($valor)),
                fn (?Model $record): bool => $record === null,
            );
    }

    /**
     * Fecha de entrega = fecha de alta de la asignación.
     *
     * @param  class-string<GestorAsignaciones>  $gestor
     */
    public static function fechaEntrega(string $gestor, Closure $alCambiar): DatePicker
    {
        return DatePicker::make('fecha')
            ->label('Fecha de entrega')
            ->helperText('Es también la fecha de alta de la asignación.')
            ->default(now())
            ->maxDate(now())
            ->required()
            ->live()
            ->afterStateUpdated($alCambiar)
            ->rule(fn (Get $get, ?Model $record): Closure => self::regla(
                fn (mixed $valor): ?string => app($gestor)->errorFechaEntrega(
                    $record?->asignacion?->{app($gestor)->campoDispositivo()} ?? $get(app($gestor)->campoDispositivo()),
                    $valor,
                    $record?->asignacion,
                ),
            ));
    }

    /**
     * Fecha de recepción = fecha de baja de la asignación.
     *
     * @param  class-string<GestorAsignaciones>  $gestor
     * @param  class-string<Model>  $modeloAsignacion
     */
    public static function fechaRecepcion(string $gestor, string $modeloAsignacion, Closure $alCambiar): DatePicker
    {
        return DatePicker::make('fecha')
            ->label('Fecha de recepción')
            ->helperText('Es también la fecha de baja de la asignación.')
            ->default(now())
            ->maxDate(now())
            ->required()
            ->live()
            ->afterStateUpdated($alCambiar)
            ->rule(fn (Get $get, ?Model $record): Closure => self::regla(function (mixed $valor) use ($gestor, $get, $record, $modeloAsignacion): ?string {
                $asignacion = $record?->asignacion ?? $modeloAsignacion::query()->find($get('asignacion_id'));

                return $asignacion === null ? null : app($gestor)->errorFechaRecepcion($asignacion, $valor);
            }));
    }

    /**
     * Convierte un validador «devuelve el mensaje o null» en una regla de Laravel.
     *
     * @param  Closure(mixed): ?string  $validador
     */
    public static function regla(Closure $validador): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($validador): void {
            if (($mensaje = $validador($value)) !== null) {
                $fail($mensaje);
            }
        };
    }
}

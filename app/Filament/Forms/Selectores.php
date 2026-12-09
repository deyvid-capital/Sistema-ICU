<?php

namespace App\Filament\Forms;

use App\Filament\Forms\Components\CrudSelect;
use App\Models\AsigCelular;
use App\Models\AsignacionEquipo;
use App\Models\Cargador;
use App\Models\Celular;
use App\Models\Equipo;
use App\Models\User;
use Carbon\CarbonInterface;
use Closure;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Selectores de solo lectura que se repiten en varios formularios (equipo, usuario...),
 * con el mismo aspecto ordenado: etiqueta y, debajo, un dato secundario en gris.
 *
 * Son CrudSelect sin formularios, así que no muestran «+ Crear» ni el menú ⋮.
 */
class Selectores
{
    /**
     * Equipo en dos líneas, con el ícono centrado entre ellas:
     *
     *     [ícono]  S.T.: ABC1234
     *              Nombre de equipo: BOCSIA06
     *
     * Se busca por service tag o por nombre.
     *
     * @param  Closure(Builder, ?Model): Builder|null  $modifyQueryUsing  Filtra los equipos ofrecidos.
     */
    public static function equipo(string $campo = 'service_tag', ?Closure $modifyQueryUsing = null): CrudSelect
    {
        return CrudSelect::make($campo)
            ->label('Equipo')
            ->optionsFromModel(
                Equipo::class,
                'service_tag',
                fn (Builder $query, ?Model $record): Builder => $modifyQueryUsing
                    ? $modifyQueryUsing($query, $record)
                    : $query,
            )
            ->getOptionLabelFromRecordUsing(fn (Equipo $record): string => 'S.T.: '.$record->service_tag)
            ->optionIcon(Heroicon::OutlinedComputerDesktop)
            ->optionDescription(fn (?Model $record): ?string => filled($record?->getAttribute('nombre_equipo'))
                ? 'Nombre de equipo: '.$record->getAttribute('nombre_equipo')
                : null)
            ->placeholder('Elige un equipo')
            ->noOptionsMessage('No hay equipos disponibles.')
            ->noSearchResultsMessage('Ningún equipo coincide con el service tag o el nombre.')
            ->readOnlyOptions();
    }

    /**
     * Usuario: nombre y, debajo, «cargo · área» en gris.
     *
     * @param  Closure(Builder, ?Model): Builder|null  $modifyQueryUsing  Filtra los usuarios ofrecidos.
     */
    public static function usuario(string $campo = 'usuario_id', ?Closure $modifyQueryUsing = null): CrudSelect
    {
        return CrudSelect::make($campo)
            ->label('Usuario')
            ->optionsFromModel(
                User::class,
                'name',
                function (Builder $query, ?Model $record) use ($modifyQueryUsing): Builder {
                    $query->with(['cargo', 'area']);

                    return $modifyQueryUsing ? $modifyQueryUsing($query, $record) : $query;
                },
            )
            ->optionIcon(Heroicon::OutlinedUser)
            ->optionDescription(fn (?Model $record): ?string => $record instanceof User
                ? collect([$record->cargo?->cargo, $record->area?->area])->filter()->implode(' · ') ?: null
                : null)
            ->placeholder('Elige un usuario')
            ->noOptionsMessage('No hay usuarios disponibles.')
            ->noSearchResultsMessage('Ningún usuario coincide con la búsqueda.')
            ->readOnlyOptions();
    }

    /**
     * Cargador en dos líneas: «S/N: …» y, debajo, marca y modelo.
     *
     * @param  Closure(Builder, ?Model): Builder|null  $modifyQueryUsing  Filtra los cargadores ofrecidos.
     */
    public static function cargador(string $campo = 'serial_cargador', ?Closure $modifyQueryUsing = null): CrudSelect
    {
        return CrudSelect::make($campo)
            ->label('Cargador')
            ->optionsFromModel(
                Cargador::class,
                'serial',
                fn (Builder $query, ?Model $record): Builder => $modifyQueryUsing
                    ? $modifyQueryUsing($query, $record)
                    : $query,
            )
            ->getOptionLabelFromRecordUsing(fn (Cargador $record): string => 'S/N: '.$record->serial)
            ->optionIcon(Heroicon::OutlinedBolt)
            ->optionDescription(fn (?Model $record): ?string => $record instanceof Cargador
                ? trim("{$record->marca} {$record->modelo}") ?: null
                : null)
            ->placeholder('Elige un cargador')
            ->noOptionsMessage('No hay cargadores disponibles.')
            ->noSearchResultsMessage('Ningún cargador coincide con el serial, la marca o el modelo.')
            ->readOnlyOptions();
    }

    /**
     * Entrega de equipo (su asignación) en dos líneas: «S.T.: …» y, debajo,
     * «usuario · Entrega N° … del dd/mm/aaaa».
     *
     * @param  Closure(Builder, ?Model): Builder|null  $modifyQueryUsing  Filtra las asignaciones ofrecidas.
     */
    public static function asignacionEquipo(string $campo = 'asignacion_id', ?Closure $modifyQueryUsing = null): CrudSelect
    {
        return CrudSelect::make($campo)
            ->label('Entrega')
            ->optionsFromModel(
                AsignacionEquipo::class,
                'service_tag',
                function (Builder $query, ?Model $record) use ($modifyQueryUsing): Builder {
                    $query->with(['usuario', 'entrega'])->orderByDesc('fecha_inicio');

                    return $modifyQueryUsing ? $modifyQueryUsing($query, $record) : $query;
                },
            )
            ->getOptionLabelFromRecordUsing(fn (AsignacionEquipo $record): string => 'S.T.: '.$record->service_tag)
            ->optionIcon(Heroicon::OutlinedLink)
            ->optionDescription(fn (?Model $record): ?string => $record instanceof AsignacionEquipo
                ? collect([
                    $record->usuario?->name ?? 'Sin usuario',
                    self::descripcionEntrega($record->entrega?->numero, $record->fecha_inicio),
                ])->filter()->implode(' · ')
                : null)
            ->placeholder('Elige una entrega')
            ->noOptionsMessage('No hay entregas pendientes de recepción.')
            ->noSearchResultsMessage('Ninguna entrega coincide con el service tag o el usuario.')
            ->readOnlyOptions();
    }

    /**
     * Celular en dos líneas: «marca modelo» y, debajo, «IMEI: …».
     * Se busca por marca, modelo o IMEI.
     *
     * @param  Closure(Builder, ?Model): Builder|null  $modifyQueryUsing  Filtra los celulares ofrecidos.
     */
    public static function celular(string $campo = 'celular_id', ?Closure $modifyQueryUsing = null): CrudSelect
    {
        return CrudSelect::make($campo)
            ->label('Celular')
            ->optionsFromModel(
                Celular::class,
                'modelo',
                function (Builder $query, ?Model $record) use ($modifyQueryUsing): Builder {
                    $query->reorder()->orderBy('marca')->orderBy('modelo');

                    return $modifyQueryUsing ? $modifyQueryUsing($query, $record) : $query;
                },
            )
            ->getOptionLabelFromRecordUsing(fn (Celular $record): string => $record->etiqueta)
            ->optionIcon(Heroicon::OutlinedDevicePhoneMobile)
            ->optionDescription(fn (?Model $record): ?string => filled($record?->getAttribute('imei'))
                ? 'IMEI: '.$record->getAttribute('imei')
                : null)
            ->placeholder('Elige un celular')
            ->noOptionsMessage('No hay celulares disponibles.')
            ->noSearchResultsMessage('Ningún celular coincide con la marca, el modelo o el IMEI.')
            ->readOnlyOptions();
    }

    /**
     * Entrega de celular (su asignación) en dos líneas: el celular y, debajo,
     * «usuario · Entrega N° … del dd/mm/aaaa».
     *
     * @param  Closure(Builder, ?Model): Builder|null  $modifyQueryUsing  Filtra las asignaciones ofrecidas.
     */
    public static function asignacionCelular(string $campo = 'asignacion_id', ?Closure $modifyQueryUsing = null): CrudSelect
    {
        return CrudSelect::make($campo)
            ->label('Entrega')
            ->optionsFromModel(
                AsigCelular::class,
                'fecha_inicio',
                function (Builder $query, ?Model $record) use ($modifyQueryUsing): Builder {
                    $query->with(['celular', 'usuario', 'entrega'])->reorder()->orderByDesc('fecha_inicio');

                    return $modifyQueryUsing ? $modifyQueryUsing($query, $record) : $query;
                },
            )
            ->getOptionLabelFromRecordUsing(fn (AsigCelular $record): string => $record->celular?->etiqueta ?? 'Celular eliminado')
            ->optionIcon(Heroicon::OutlinedDevicePhoneMobile)
            ->optionDescription(fn (?Model $record): ?string => $record instanceof AsigCelular
                ? collect([
                    $record->usuario?->name ?? 'Sin usuario',
                    self::descripcionEntrega($record->entrega?->numero, $record->fecha_inicio),
                ])->filter()->implode(' · ')
                : null)
            ->placeholder('Elige una entrega')
            ->noOptionsMessage('No hay entregas de celular pendientes de recepción.')
            ->noSearchResultsMessage('Ninguna entrega coincide con el celular o el usuario.')
            ->readOnlyOptions();
    }

    private static function descripcionEntrega(?string $numero, ?CarbonInterface $fecha): ?string
    {
        if ($fecha === null) {
            return null;
        }

        return filled($numero)
            ? "Entrega N° {$numero} del {$fecha->format('d/m/Y')}"
            : 'Entrega del '.$fecha->format('d/m/Y');
    }
}

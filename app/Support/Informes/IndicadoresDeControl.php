<?php

namespace App\Support\Informes;

use App\Enums\EstadoAprobacionExcepcion;
use App\Enums\EstadoEquipo;
use App\Enums\EstadoPersona;
use App\Models\Equipo;
use App\Models\LicenciaUsuario;
use App\Models\SoftwareExc;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Conteos y scopes compartidos con los atajos `?casos=` de los informes.
 *
 * Cada método es un conteo en la base (nunca carga colecciones). «Activa» y
 * «de baja» siguen el último movimiento (EstadoPersona): un reingreso cuenta
 * como activo. Los registros eliminados no cuentan.
 */
class IndicadoresDeControl
{
    /**
     * Relaciones de User con accesos que tienen columna `estado`.
     *
     * @var list<string>
     */
    public const RELACIONES_DE_ACCESO = [
        'accesosDaza',
        'accesosInternet',
        'accesosSharepoint',
        'accesosSistemas',
        'unidadesCompartidas',
        'accesosVirtual',
        'fortitokens',
        'azureAd',
    ];

    /**
     * @return Builder<User>
     */
    public static function personas(EstadoPersona $estado): Builder
    {
        return $estado->filtrar(User::query());
    }

    /**
     * Equipos en uso (asignados) cuya garantía ya terminó.
     *
     * @param  Builder<Equipo>  $equipos
     * @return Builder<Equipo>
     */
    public static function soloEquiposConGarantiaVencida(Builder $equipos): Builder
    {
        return $equipos
            ->where('estado', EstadoEquipo::Asignado)
            ->whereDate('venc_garantia', '<', today());
    }

    public function licenciasDePersonasDeBaja(): int
    {
        return LicenciaUsuario::query()
            ->where('estado', true)
            ->whereHas('usuario', fn (Builder $usuarios): Builder => EstadoPersona::DeBaja->filtrar($usuarios))
            ->count();
    }

    public function excepcionesPendientes(): int
    {
        return SoftwareExc::query()
            ->where('estado_aprobacion', EstadoAprobacionExcepcion::Pendiente)
            ->count();
    }

    public function equiposConGarantiaVencida(): int
    {
        return self::soloEquiposConGarantiaVencida(Equipo::query())->count();
    }
}

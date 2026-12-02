<?php

namespace App\Support\Auditoria;

use App\Enums\DominioActividad;

/**
 * Deja en `activity_log` cada descarga del Centro de Informes: quién, qué
 * informe, con qué filtros y cuántas filas. Así también se audita a quien audita.
 */
class AuditorInformes
{
    public const EVENTO_DESCARGA = 'informe_descargado';

    /**
     * @param  list<string>  $filtros  Etiquetas de los filtros aplicados, como se ven en pantalla.
     */
    public function descargado(string $informe, string $formato, array $filtros, int $filas): void
    {
        activity(DominioActividad::Informes->value)
            ->event(self::EVENTO_DESCARGA)
            ->causedBy(auth()->user())
            ->withProperties([
                'informe' => $informe,
                'formato' => $formato,
                'filtros' => $filtros === [] ? 'Sin filtros' : implode(' · ', $filtros),
                'filas' => $filas,
            ])
            ->log("Descargó el informe «{$informe}» ({$formato})");
    }
}

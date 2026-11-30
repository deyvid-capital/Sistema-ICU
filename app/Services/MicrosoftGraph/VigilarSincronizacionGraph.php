<?php

namespace App\Services\MicrosoftGraph;

use App\Enums\EstadoSincronizacionGraph;
use App\Filament\Clusters\Configuracion\Pages\SincronizacionLicencias;
use App\Models\GraphSyncRun;
use App\Notifications\CriticalEventNotification;
use App\Support\Notifications\NotifyAdmins;
use Throwable;

/**
 * Avisa a los administradores si las dos últimas corridas fallaron o si pasan
 * 48 horas sin una corrida correcta. Se revisa al cerrar cada corrida.
 */
class VigilarSincronizacionGraph
{
    public const HORAS_SIN_CORRECTA = 48;

    public function revisar(): void
    {
        $ultimas = GraphSyncRun::query()
            ->where('estado', '!=', EstadoSincronizacionGraph::EnCurso)
            ->latest('id')
            ->limit(2)
            ->pluck('estado');

        if ($ultimas->count() === 2 && $ultimas->every(fn (EstadoSincronizacionGraph $estado): bool => $estado === EstadoSincronizacionGraph::Fallida)) {
            $this->avisar(
                'Microsoft 365: dos sincronizaciones fallidas seguidas',
                'Las dos últimas sincronizaciones de licencias fallaron. Revisa la conexión con Microsoft 365.',
            );

            return;
        }

        if ($this->sinCorrectaHaceDemasiado()) {
            $this->avisar(
                'Microsoft 365: '.self::HORAS_SIN_CORRECTA.' horas sin sincronizar',
                'Hace más de '.self::HORAS_SIN_CORRECTA.' horas que no hay una sincronización de licencias correcta.',
            );
        }
    }

    public function sinCorrectaHaceDemasiado(): bool
    {
        $limite = now()->subHours(self::HORAS_SIN_CORRECTA);

        $ultimaCorrecta = GraphSyncRun::query()
            ->where('estado', EstadoSincronizacionGraph::Correcta)
            ->max('finalizada_en');

        if ($ultimaCorrecta !== null) {
            return $limite->greaterThan($ultimaCorrecta);
        }

        $primera = GraphSyncRun::query()->min('created_at');

        return $primera !== null && $limite->greaterThan($primera);
    }

    private function avisar(string $titulo, string $cuerpo): void
    {
        $url = null;

        try {
            $url = SincronizacionLicencias::getUrl(panel: 'admin');
        } catch (Throwable) {
            // Sin panel resuelto (consola sin URL): el aviso sale sin enlace.
        }

        NotifyAdmins::dispatch(
            title: $titulo,
            body: $cuerpo,
            url: $url,
            icon: 'heroicon-o-cloud',
            color: 'danger',
            severity: CriticalEventNotification::SEVERIDAD_ALTA,
        );
    }
}

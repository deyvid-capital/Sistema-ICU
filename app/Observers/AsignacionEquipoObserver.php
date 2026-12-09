<?php

namespace App\Observers;

use App\Filament\Resources\EntregaEquipos\EntregaEquipoResource;
use App\Models\AsignacionEquipo;
use App\Models\User;
use App\Notifications\CriticalEventNotification;
use App\Support\Notifications\NotifyAdmins;

class AsignacionEquipoObserver
{
    public function created(AsignacionEquipo $asignacion): void
    {
        NotifyAdmins::dispatch(
            title: 'Nueva entrega de equipo',
            body: "Equipo {$asignacion->service_tag} entregado a {$this->usuario($asignacion)} por {$this->actor()}.",
            url: EntregaEquipoResource::getUrl('index'),
            icon: 'heroicon-o-computer-desktop',
            color: 'info',
            severity: CriticalEventNotification::SEVERIDAD_ALTA,
        );
    }

    public function deleted(AsignacionEquipo $asignacion): void
    {
        NotifyAdmins::dispatch(
            title: 'Entrega de equipo eliminada',
            body: "Se eliminó la entrega del equipo {$asignacion->service_tag} ({$this->usuario($asignacion)}) — por {$this->actor()}.",
            url: EntregaEquipoResource::getUrl('index'),
            icon: 'heroicon-o-trash',
            color: 'danger',
            severity: CriticalEventNotification::SEVERIDAD_ALTA,
        );
    }

    private function usuario(AsignacionEquipo $asignacion): string
    {
        return User::withTrashed()->find($asignacion->usuario_id)?->name ?? (string) $asignacion->usuario_id;
    }

    private function actor(): string
    {
        return auth()->user()?->name ?? 'Sistema';
    }
}

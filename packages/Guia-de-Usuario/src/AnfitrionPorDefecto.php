<?php

namespace SistemaIcu\Documentacion;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Panel;
use Illuminate\Foundation\Auth\User;
use SistemaIcu\Documentacion\Contracts\Anfitrion;

/**
 * Anfitrión mínimo: el panel con el tema de Filament tal cual, el disco
 * `local` y avisos por la notificación de base de datos de Filament. Sirve
 * de punto de partida; el sistema real aporta el suyo.
 */
class AnfitrionPorDefecto implements Anfitrion
{
    public function personalizarPanel(Panel $panel): Panel
    {
        return $panel;
    }

    public function disco(): string
    {
        return 'local';
    }

    public function urlDelSistema(): string
    {
        return url('/');
    }

    public function logoParaPdf(): ?string
    {
        return null;
    }

    public function avisar(User $usuario, string $titulo, string $cuerpo, ?string $url = null, bool $exito = true): void
    {
        $aviso = Notification::make()->title($titulo)->body($cuerpo);

        $exito ? $aviso->success() : $aviso->danger();

        if ($url !== null) {
            $aviso->actions([Action::make('abrir')->label('Abrir')->url($url)]);
        }

        $aviso->sendToDatabase($usuario);
    }
}

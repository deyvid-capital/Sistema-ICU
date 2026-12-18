<?php

namespace SistemaIcu\Documentacion\Contracts;

use Filament\Panel;
use Illuminate\Foundation\Auth\User;

/**
 * Lo que el sistema anfitrión aporta a la guía. Es el único punto de contacto:
 * el plugin no usa ninguna clase del sistema directamente.
 *
 * El sistema lo implementa en una sola clase y la indica en
 * `config/documentacion-icu.php` (`anfitrion`).
 */
interface Anfitrion
{
    /**
     * Aplica al panel de la guía la identidad del sistema: tema, logo, colores,
     * fuentes y el middleware de autenticación propio (por ejemplo, 2FA).
     */
    public function personalizarPanel(Panel $panel): Panel;

    /**
     * Disco confidencial donde se guardan los PDF generados. Nunca uno público.
     */
    public function disco(): string;

    /**
     * Dirección a la que lleva "Volver al sistema".
     */
    public function urlDelSistema(): string;

    /**
     * Ruta en disco del logo para la portada del PDF, o null si no hay.
     */
    public function logoParaPdf(): ?string;

    /**
     * Avisa al usuario por el canal del sistema (la campana).
     *
     * @param  bool  $exito  false si se avisa de un fallo.
     */
    public function avisar(User $usuario, string $titulo, string $cuerpo, ?string $url = null, bool $exito = true): void;
}

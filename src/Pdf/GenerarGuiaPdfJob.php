<?php

namespace SistemaIcu\Documentacion\Pdf;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use SistemaIcu\Documentacion\Contracts\Anfitrion;
use Throwable;

/**
 * Genera en cola el PDF de la guía con lo que el usuario puede ver en el
 * momento de generarlo, y le avisa por la campana cuando está listo.
 */
class GenerarGuiaPdfJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /**
     * Browsershot usa un timeout interno de 120 s; damos algo de margen.
     */
    public int $timeout = 180;

    public int $tries = 2;

    /**
     * @param  string|null  $capitulo  Slug del capítulo, o null para toda la guía del usuario.
     */
    public function __construct(
        public string $usuarioId,
        public ?string $capitulo = null,
    ) {}

    public function handle(GuiaPdf $pdf, Anfitrion $anfitrion): void
    {
        $usuario = $this->usuario();

        if ($usuario === null || ! $pdf->generar($usuario, $this->capitulo)) {
            return;
        }

        $anfitrion->avisar(
            $usuario,
            'Tu guía en PDF está lista',
            'Ya puedes descargar la guía de usuario que pediste.',
            route('filament.guia.pdf', array_filter(['capitulo' => $this->capitulo])),
        );
    }

    public function failed(Throwable $exception): void
    {
        $usuario = $this->usuario();

        if ($usuario === null) {
            return;
        }

        app(Anfitrion::class)->avisar(
            $usuario,
            'No se pudo generar la guía en PDF',
            'Vuelve a intentarlo en unos minutos. Si el problema sigue, avisa a un administrador.',
            exito: false,
        );
    }

    private function usuario(): ?User
    {
        return config('documentacion-icu.modelo_usuario')::query()->find($this->usuarioId);
    }
}

<?php

namespace SistemaIcu\Documentacion\Http\Controllers;

use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use SistemaIcu\Documentacion\Contenido\Guia;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Sirve una captura de la guía. Las capturas no están en `public/`: solo
 * las recibe quien puede ver el capítulo al que pertenecen. Cualquier otro
 * caso responde 404, igual que una imagen que no existe.
 */
class ImagenGuiaController
{
    public function __invoke(
        Request $request,
        Guia $guia,
        string $capitulo,
        string $archivo,
    ): BinaryFileResponse {
        $usuario = $request->user();

        abort_unless($usuario instanceof User && $guia->capituloVisible($usuario, $capitulo) !== null, 404);

        $ruta = $guia->rutaDeImagen($capitulo, $archivo) ?? abort(404);

        return response()->file($ruta, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}

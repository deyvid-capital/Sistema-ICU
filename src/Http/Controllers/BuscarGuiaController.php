<?php

namespace SistemaIcu\Documentacion\Http\Controllers;

use Illuminate\Foundation\Auth\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use SistemaIcu\Documentacion\Contenido\Guia;
use SistemaIcu\Documentacion\Filament\Pages\VerPagina;

/**
 * Busca en la guía solo lo visible para el usuario en sesión.
 * La respuesta no incluye páginas que darían 404.
 */
class BuscarGuiaController
{
    public function __invoke(Request $request, Guia $guia): JsonResponse
    {
        $usuario = $request->user();

        abort_unless($usuario instanceof User, 404);

        $resultados = array_map(
            fn (array $entrada): array => [
                ...$entrada,
                'url' => VerPagina::getUrl([
                    'capitulo' => $entrada['capitulo'],
                    'pagina' => $entrada['pagina'],
                ]),
            ],
            $guia->buscar($usuario, (string) $request->query('q', '')),
        );

        return response()->json(array_slice($resultados, 0, 8));
    }
}

<?php

namespace SistemaIcu\Documentacion\Contenido;

use Illuminate\Foundation\Auth\User;

/**
 * El menú lateral de la guía para un usuario: grupos, capítulos y páginas,
 * solo con lo que puede ver. Todos los capítulos siguen el mismo patrón
 * (grupo → capítulo con icono → páginas), tengan una página o varias.
 *
 * Lo pinta el componente `documentacion-icu::menu`.
 */
final class Menu
{
    /**
     * Grupo de los capítulos que no declaran uno.
     */
    public const GRUPO_POR_DEFECTO = 'General';

    public const ICONO_POR_DEFECTO = 'heroicon-o-book-open';

    public function __construct(private Guia $guia) {}

    /**
     * @return list<array{
     *     clave: string,
     *     etiqueta: string,
     *     capitulos: list<array{
     *         clave: string,
     *         slug: string,
     *         titulo: string,
     *         icono: string,
     *         paginas: list<array{slug: string, titulo: string}>
     *     }>
     * }>
     */
    public function para(User $usuario): array
    {
        $grupos = [];

        foreach ($this->guia->visiblesPara($usuario) as $capitulo) {
            $etiqueta = filled($capitulo->grupo) ? (string) $capitulo->grupo : self::GRUPO_POR_DEFECTO;

            $grupos[$etiqueta] ??= [
                'clave' => 'g:'.$etiqueta,
                'etiqueta' => $etiqueta,
                'capitulos' => [],
            ];

            $grupos[$etiqueta]['capitulos'][] = [
                'clave' => 'c:'.$capitulo->slug,
                'slug' => $capitulo->slug,
                'titulo' => $capitulo->titulo,
                'icono' => is_string($capitulo->icono) && $capitulo->icono !== ''
                    ? $capitulo->icono
                    : self::ICONO_POR_DEFECTO,
                'paginas' => array_map(
                    fn (Pagina $pagina): array => ['slug' => $pagina->slug, 'titulo' => $pagina->titulo],
                    $capitulo->paginasVisiblesPara($usuario),
                ),
            ];
        }

        return array_values($grupos);
    }
}

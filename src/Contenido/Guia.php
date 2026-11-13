<?php

namespace SistemaIcu\Documentacion\Contenido;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Lee la guía de usuario desde disco (carpeta docs/ del paquete) y aplica la regla de
 * permisos. Cada carpeta es un capítulo:
 *
 *   docs/<slug>/capitulo.php   título, grupo, orden, permiso y secciones
 *   docs/<slug>/<seccion>.md   contenido de cada sección
 *
 * El contenido vive en el repositorio del paquete: llega a producción con cada versión.
 */
class Guia
{
    private const SLUG = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    private const IMAGEN = '/^[a-z0-9]+(?:-[a-z0-9]+)*\.webp$/';

    /**
     * @var Collection<string, Capitulo>|null
     */
    private ?Collection $capitulos = null;

    public function __construct(private string $ruta) {}

    /**
     * Todos los capítulos, por orden y luego por título.
     *
     * @return Collection<string, Capitulo>
     */
    public function capitulos(): Collection
    {
        return $this->capitulos ??= collect(glob($this->ruta.'/*/capitulo.php') ?: [])
            ->map(fn (string $archivo): Capitulo => $this->leerCapitulo($archivo))
            ->sortBy([['orden', 'asc'], ['titulo', 'asc']])
            ->keyBy('slug');
    }

    /**
     * @return Collection<string, Capitulo>
     */
    public function visiblesPara(User $usuario): Collection
    {
        return $this->capitulos()->filter(fn (Capitulo $capitulo): bool => $capitulo->esVisiblePara($usuario));
    }

    /**
     * El capítulo si existe y el usuario puede verlo.
     */
    public function capituloVisible(User $usuario, string $slug): ?Capitulo
    {
        $capitulo = $this->capitulos()->get($slug);

        return $capitulo?->esVisiblePara($usuario) ? $capitulo : null;
    }

    /**
     * Ruta en disco de una captura, o null si el nombre no es válido o no existe.
     */
    public function rutaDeImagen(string $capitulo, string $archivo): ?string
    {
        if (preg_match(self::SLUG, $capitulo) !== 1 || preg_match(self::IMAGEN, $archivo) !== 1) {
            return null;
        }

        $ruta = "{$this->ruta}/{$capitulo}/img/{$archivo}";

        return is_file($ruta) ? $ruta : null;
    }

    /**
     * URL autenticada de una captura. Lleva la fecha del archivo para que el
     * navegador no muestre una versión vieja tras regenerar las capturas.
     */
    public function urlDeImagen(string $capitulo, string $archivo): string
    {
        return route('filament.guia.imagen', [
            'capitulo' => $capitulo,
            'archivo' => $archivo,
            'v' => $this->versionDeImagen($capitulo, $archivo),
        ]);
    }

    /**
     * Versión de una captura (fecha del archivo), para invalidar cachés.
     */
    public function versionDeImagen(string $capitulo, string $archivo): ?int
    {
        $ruta = $this->rutaDeImagen($capitulo, $archivo);

        if ($ruta === null) {
            return null;
        }

        return filemtime($ruta) ?: null;
    }

    /**
     * La captura como data URI, para documentos sin sesión (PDF).
     */
    public function imagenIncrustada(string $capitulo, string $archivo): ?string
    {
        $ruta = $this->rutaDeImagen($capitulo, $archivo);

        if ($ruta === null) {
            return null;
        }

        return 'data:image/webp;base64,'.base64_encode((string) file_get_contents($ruta));
    }

    /**
     * Capturas existentes en disco de un capítulo, por nombre de archivo.
     *
     * @return list<string>
     */
    public function imagenesEnDisco(string $capitulo): array
    {
        return array_map(basename(...), glob("{$this->ruta}/{$capitulo}/img/*.webp") ?: []);
    }

    private function leerCapitulo(string $archivo): Capitulo
    {
        $carpeta = dirname($archivo);
        $slug = basename($carpeta);
        $datos = require $archivo;

        if (! is_array($datos) || blank($datos['titulo'] ?? null)) {
            throw new InvalidArgumentException("Guía: [{$archivo}] debe devolver un arreglo con al menos 'titulo'.");
        }

        $this->validarSlug($slug, $archivo);

        $secciones = array_map(function (array $seccion) use ($carpeta, $archivo): Seccion {
            $this->validarSlug((string) ($seccion['slug'] ?? ''), $archivo);

            return new Seccion(
                capitulo: basename($carpeta),
                slug: $seccion['slug'],
                titulo: (string) ($seccion['titulo'] ?? $seccion['slug']),
                permisos: Permisos::normalizar($seccion['permiso'] ?? []),
                archivo: "{$carpeta}/{$seccion['slug']}.md",
            );
        }, array_values($datos['secciones'] ?? []));

        return new Capitulo(
            slug: $slug,
            titulo: (string) $datos['titulo'],
            grupo: $datos['grupo'] ?? null,
            icono: $datos['icono'] ?? null,
            orden: (int) ($datos['orden'] ?? 0),
            resumen: $datos['resumen'] ?? null,
            permisos: Permisos::normalizar($datos['permiso'] ?? []),
            secciones: $secciones,
        );
    }

    private function validarSlug(string $slug, string $archivo): void
    {
        if (preg_match(self::SLUG, $slug) !== 1) {
            throw new InvalidArgumentException("Guía: slug inválido [{$slug}] en [{$archivo}]. Usa minúsculas, números y guiones.");
        }
    }
}

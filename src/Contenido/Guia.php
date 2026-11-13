<?php

namespace SistemaIcu\Documentacion\Contenido;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;
use League\CommonMark\Extension\FrontMatter\Exception\InvalidFrontMatterException;

/**
 * Lee la guía de usuario desde disco (carpeta docs/ del paquete) y aplica la regla de
 * permisos. El formato es el de la documentación de Filament:
 *
 *   docs/<nn>-<slug>/index.md       capítulo (frontmatter)
 *   docs/<nn>-<slug>/<nn>-<pagina>.md
 *
 * El número del nombre da el orden y no forma parte del slug ni de la URL.
 */
class Guia
{
    private const SLUG = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    private const CARPETA = '/^(\d{2})-([a-z0-9]+(?:-[a-z0-9]+)*)$/';

    private const PAGINA = '/^(\d{2})-([a-z0-9]+(?:-[a-z0-9]+)*)\.md$/';

    private const IMAGEN = '/^[a-z0-9]+(?:-[a-z0-9]+)*\.webp$/';

    /**
     * Slugs que chocan con rutas del panel (/guia/pdf, /guia/img, …).
     *
     * @var list<string>
     */
    public const SLUGS_RESERVADOS = ['pdf', 'img', 'logout', 'login', 'buscar'];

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
        if ($this->capitulos !== null) {
            return $this->capitulos;
        }

        $lista = collect(glob($this->ruta.'/*/index.md') ?: [])
            ->map(fn (string $archivo): Capitulo => $this->leerCapitulo($archivo))
            ->sortBy([['orden', 'asc'], ['titulo', 'asc']])
            ->values();

        $duplicados = $lista->pluck('slug')->duplicates()->unique()->values();

        if ($duplicados->isNotEmpty()) {
            throw new InvalidArgumentException(
                'Guía: slug de capítulo repetido: '.$duplicados->implode(', ').'.',
            );
        }

        return $this->capitulos = $lista->keyBy('slug');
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
     * Página anterior y siguiente visibles para el usuario (cruzando capítulos).
     *
     * @return array{anterior: ?array{titulo: string, capitulo: string, pagina: string}, siguiente: ?array{titulo: string, capitulo: string, pagina: string}}
     */
    public function anteriorYSiguiente(User $usuario, Pagina $pagina): array
    {
        $planas = $this->paginasVisiblesEnOrden($usuario);
        $indice = null;

        foreach ($planas as $i => $actual) {
            if ($actual->capitulo === $pagina->capitulo && $actual->slug === $pagina->slug) {
                $indice = $i;
                break;
            }
        }

        if ($indice === null) {
            return ['anterior' => null, 'siguiente' => null];
        }

        return [
            'anterior' => isset($planas[$indice - 1]) ? $this->enlaceDe($planas[$indice - 1]) : null,
            'siguiente' => isset($planas[$indice + 1]) ? $this->enlaceDe($planas[$indice + 1]) : null,
        ];
    }

    /**
     * Busca en títulos y texto plano de lo que el usuario puede ver.
     * Sin acentos ni mayúsculas; sin sintaxis Markdown.
     *
     * @return list<array{titulo: string, resumen: ?string, capitulo: string, capitulo_titulo: string, pagina: string, grupo: ?string}>
     */
    public function buscar(User $usuario, string $texto): array
    {
        $consulta = $this->normalizarParaBusqueda($texto);

        if (mb_strlen($consulta) < 2) {
            return [];
        }

        $resultados = [];

        foreach ($this->visiblesPara($usuario) as $capitulo) {
            foreach ($capitulo->paginasVisiblesPara($usuario) as $pagina) {
                $haystack = $this->normalizarParaBusqueda(implode(' ', array_filter([
                    $pagina->titulo,
                    $pagina->resumen,
                    $capitulo->titulo,
                    $pagina->textoPlano(),
                ])));

                if (! str_contains($haystack, $consulta)) {
                    continue;
                }

                $resultados[] = [
                    'titulo' => $pagina->titulo,
                    'resumen' => $pagina->resumen,
                    'capitulo' => $capitulo->slug,
                    'capitulo_titulo' => $capitulo->titulo,
                    'pagina' => $pagina->slug,
                    'grupo' => $capitulo->grupo,
                ];
            }
        }

        return $resultados;
    }

    /**
     * Ruta en disco de una captura, o null si el nombre no es válido o no existe.
     */
    public function rutaDeImagen(string $capitulo, string $archivo): ?string
    {
        if (preg_match(self::SLUG, $capitulo) !== 1 || preg_match(self::IMAGEN, $archivo) !== 1) {
            return null;
        }

        $carpeta = $this->capitulos()->get($capitulo)?->carpeta;

        if ($carpeta === null) {
            return null;
        }

        $ruta = "{$carpeta}/img/{$archivo}";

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
        $carpeta = $this->capitulos()->get($capitulo)?->carpeta;

        if ($carpeta === null) {
            return [];
        }

        return array_map(basename(...), glob("{$carpeta}/img/*.webp") ?: []);
    }

    /**
     * @return list<Pagina>
     */
    private function paginasVisiblesEnOrden(User $usuario): array
    {
        $planas = [];

        foreach ($this->visiblesPara($usuario) as $capitulo) {
            foreach ($capitulo->paginasVisiblesPara($usuario) as $pagina) {
                $planas[] = $pagina;
            }
        }

        return $planas;
    }

    /**
     * @return array{titulo: string, capitulo: string, pagina: string}
     */
    private function enlaceDe(Pagina $pagina): array
    {
        return [
            'titulo' => $pagina->titulo,
            'capitulo' => $pagina->capitulo,
            'pagina' => $pagina->slug,
        ];
    }

    private function leerCapitulo(string $archivo): Capitulo
    {
        $carpeta = dirname($archivo);
        $carpetaRelativa = basename($carpeta);

        if (preg_match(self::CARPETA, $carpetaRelativa, $partes) !== 1) {
            throw new InvalidArgumentException("Guía: la carpeta [{$carpetaRelativa}] debe ser NN-slug (ej. 01-primeros-pasos).");
        }

        $orden = (int) $partes[1];
        $slug = $partes[2];
        $this->validarSlug($slug, $archivo);

        try {
            $partesMd = RenderizadorMarkdown::separar((string) file_get_contents($archivo));
        } catch (InvalidFrontMatterException $excepcion) {
            throw new InvalidArgumentException("Guía: encabezado inválido en [{$archivo}]: {$excepcion->getMessage()}", 0, $excepcion);
        }

        $meta = $partesMd['meta'];

        if (blank($meta['titulo'] ?? null)) {
            throw new InvalidArgumentException("Guía: [{$archivo}] debe declarar 'titulo' en el encabezado.");
        }

        $paginasMeta = collect(glob($carpeta.'/*.md') ?: [])
            ->filter(fn (string $ruta): bool => basename($ruta) !== 'index.md')
            ->map(function (string $ruta) use ($carpetaRelativa): array {
                $nombre = basename($ruta);

                if (preg_match(self::PAGINA, $nombre, $partes) !== 1) {
                    throw new InvalidArgumentException("Guía: la página [{$carpetaRelativa}/{$nombre}] debe ser NN-slug.md.");
                }

                return ['orden' => (int) $partes[1], 'slug' => $partes[2], 'ruta' => $ruta];
            })
            ->sortBy('orden')
            ->values();

        $paginasDuplicadas = $paginasMeta->pluck('slug')->duplicates()->unique()->values();

        if ($paginasDuplicadas->isNotEmpty()) {
            throw new InvalidArgumentException(
                "Guía: slug de página repetido en [{$carpetaRelativa}]: ".$paginasDuplicadas->implode(', ').'.',
            );
        }

        $paginas = $paginasMeta
            ->map(fn (array $pagina): Pagina => $this->leerPagina($slug, $pagina['slug'], $pagina['ruta']))
            ->all();

        return new Capitulo(
            slug: $slug,
            titulo: (string) $meta['titulo'],
            grupo: isset($meta['grupo']) ? (string) $meta['grupo'] : null,
            icono: isset($meta['icono']) ? (string) $meta['icono'] : null,
            orden: $orden,
            resumen: isset($meta['resumen']) ? (string) $meta['resumen'] : null,
            permisos: Permisos::normalizar($meta['permiso'] ?? []),
            paginas: $paginas,
            carpeta: $carpeta,
            carpetaRelativa: $carpetaRelativa,
        );
    }

    private function leerPagina(string $capitulo, string $slug, string $archivo): Pagina
    {
        $this->validarSlug($slug, $archivo);

        try {
            $partes = RenderizadorMarkdown::separar((string) file_get_contents($archivo));
        } catch (InvalidFrontMatterException $excepcion) {
            throw new InvalidArgumentException("Guía: encabezado inválido en [{$archivo}]: {$excepcion->getMessage()}", 0, $excepcion);
        }

        $meta = $partes['meta'];

        if (blank($meta['titulo'] ?? null)) {
            throw new InvalidArgumentException("Guía: [{$archivo}] debe declarar 'titulo' en el encabezado.");
        }

        return new Pagina(
            capitulo: $capitulo,
            slug: $slug,
            titulo: (string) $meta['titulo'],
            resumen: isset($meta['resumen']) ? (string) $meta['resumen'] : null,
            permisos: Permisos::normalizar($meta['permiso'] ?? []),
            archivo: $archivo,
        );
    }

    private function validarSlug(string $slug, string $archivo): void
    {
        if (preg_match(self::SLUG, $slug) !== 1) {
            throw new InvalidArgumentException("Guía: slug inválido [{$slug}] en [{$archivo}]. Usa minúsculas, números y guiones.");
        }

        if (in_array($slug, self::SLUGS_RESERVADOS, true)) {
            throw new InvalidArgumentException(
                "Guía: el slug [{$slug}] está reservado (rutas del panel) en [{$archivo}].",
            );
        }
    }

    private function normalizarParaBusqueda(string $texto): string
    {
        return Str::lower(Str::ascii(trim($texto)));
    }
}

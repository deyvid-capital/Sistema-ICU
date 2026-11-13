<?php

namespace SistemaIcu\Documentacion\Contenido;

use Illuminate\Foundation\Auth\User;

/**
 * Una página de un capítulo de la guía: un tema del menú y un archivo Markdown
 * en docs/<nn>-<capitulo>/<nn>-<pagina>.md.
 */
final readonly class Pagina
{
    /**
     * Imagen citada en el Markdown: ![texto](img/archivo.webp)
     */
    private const IMAGEN_EN_MARKDOWN = '/!\[[^\]]*\]\(img\/([a-z0-9-]+\.webp)\)/';

    private const IMAGEN_EN_HTML = '/<img src="img\/([a-z0-9-]+\.webp)"/';

    /**
     * @param  list<string>  $permisos  Basta con tener uno; vacío = sin restricción propia.
     */
    public function __construct(
        public string $capitulo,
        public string $slug,
        public string $titulo,
        public ?string $resumen,
        public array $permisos,
        private string $archivo,
    ) {}

    public function esVisiblePara(User $usuario): bool
    {
        return Permisos::tieneAlguno($usuario, $this->permisos);
    }

    public function existe(): bool
    {
        return is_file($this->archivo);
    }

    /**
     * El cuerpo Markdown (sin el encabezado YAML).
     */
    public function markdown(): string
    {
        return $this->existe() ? RenderizadorMarkdown::cuerpoDeArchivo($this->archivo) : '';
    }

    /**
     * Texto plano para búsquedas (sin sintaxis Markdown ni HTML).
     */
    public function textoPlano(): string
    {
        return trim(html_entity_decode(strip_tags($this->html()), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * @param  bool  $paraPdf  Las capturas van incrustadas en el HTML en vez de enlazadas.
     */
    public function html(bool $paraPdf = false): string
    {
        if (! $this->existe()) {
            return '';
        }

        return RenderizadorMarkdown::renderDeArchivo($this->archivo, $this->capitulo, $paraPdf)['html'];
    }

    /**
     * Subtítulos del HTML ya anclado (misma fuente que los ids del contenido).
     *
     * @return list<array{nivel: int, texto: string, ancla: string}>
     */
    public function subtitulos(): array
    {
        if (! $this->existe()) {
            return [];
        }

        return RenderizadorMarkdown::renderDeArchivo($this->archivo, $this->capitulo)['subtitulos'];
    }

    /**
     * Capturas citadas en la página, por nombre de archivo.
     *
     * @return list<string>
     */
    public function imagenes(): array
    {
        return self::imagenesEn($this->markdown());
    }

    /**
     * @return list<string>
     */
    public static function imagenesEn(string $markdown): array
    {
        preg_match_all(self::IMAGEN_EN_MARKDOWN, $markdown, $coincidencias);

        return array_values(array_unique($coincidencias[1]));
    }

    /**
     * Reescribe las capturas del HTML ya renderizado a la ruta autenticada o data URI.
     */
    public static function reescribirImagenes(string $html, string $capitulo, bool $paraPdf = false): string
    {
        return (string) preg_replace_callback(
            self::IMAGEN_EN_HTML,
            fn (array $imagen): string => $paraPdf
                ? '<img src="'.e(app(Guia::class)->imagenIncrustada($capitulo, $imagen[1]) ?? '').'"'
                : '<img loading="lazy" src="'.e(app(Guia::class)->urlDeImagen($capitulo, $imagen[1])).'"',
            $html,
        );
    }
}

<?php

namespace SistemaIcu\Documentacion\Contenido;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Str;

/**
 * Una sección de un capítulo de la guía: una pestaña en pantalla y un
 * archivo Markdown en disco.
 *
 * Si el Markdown incluye un encabezado "### Reglas", lo que sigue se
 * muestra aparte, en un recuadro de reglas.
 */
final readonly class Seccion
{
    private const ENCABEZADO_DE_REGLAS = '/^###\s+Reglas\b.*$/mu';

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
     * @param  bool  $paraPdf  Las capturas van incrustadas en el HTML en vez de enlazadas.
     */
    public function cuerpoHtml(bool $paraPdf = false): string
    {
        return $this->aHtml($this->partes()[0], $paraPdf);
    }

    public function reglasHtml(bool $paraPdf = false): ?string
    {
        $reglas = $this->partes()[1];

        return filled($reglas) ? $this->aHtml($reglas, $paraPdf) : null;
    }

    /**
     * Capturas citadas en la sección, por nombre de archivo.
     *
     * @return list<string>
     */
    public function imagenes(): array
    {
        return self::imagenesEn($this->markdown());
    }

    /**
     * El texto de la sección, tal como está en su archivo.
     */
    public function markdown(): string
    {
        return $this->existe() ? (string) file_get_contents($this->archivo) : '';
    }

    /**
     * Capturas citadas en un texto, por nombre de archivo.
     *
     * @return list<string>
     */
    public static function imagenesEn(string $markdown): array
    {
        preg_match_all(self::IMAGEN_EN_MARKDOWN, $markdown, $coincidencias);

        return array_values(array_unique($coincidencias[1]));
    }

    /**
     * @return array{0: string, 1: ?string} cuerpo y reglas
     */
    private function partes(): array
    {
        $partes = preg_split(self::ENCABEZADO_DE_REGLAS, $this->markdown(), 2);

        return [trim($partes[0] ?? ''), isset($partes[1]) ? trim($partes[1]) : null];
    }

    /**
     * El HTML incrustado en el Markdown se descarta y los enlaces inseguros
     * (javascript:, data:) no se generan. Las capturas (img/archivo.webp)
     * pasan a la ruta autenticada que comprueba el permiso del capítulo; en
     * el PDF, que no tiene sesión, van incrustadas.
     */
    private function aHtml(string $markdown, bool $paraPdf = false): string
    {
        $html = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        return (string) preg_replace_callback(
            self::IMAGEN_EN_HTML,
            fn (array $imagen): string => $paraPdf
                ? '<img src="'.e(app(Guia::class)->imagenIncrustada($this->capitulo, $imagen[1]) ?? '').'"'
                : '<img loading="lazy" src="'.e(app(Guia::class)->urlDeImagen($this->capitulo, $imagen[1])).'"',
            $html,
        );
    }
}

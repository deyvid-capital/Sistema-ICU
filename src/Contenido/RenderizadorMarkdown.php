<?php

namespace SistemaIcu\Documentacion\Contenido;

use Illuminate\Support\Str;
use League\CommonMark\Extension\FrontMatter\Data\SymfonyYamlFrontMatterParser;
use League\CommonMark\Extension\FrontMatter\Exception\InvalidFrontMatterException;
use League\CommonMark\Extension\FrontMatter\FrontMatterParser;

/**
 * Lee el encabezado YAML de un .md y convierte el cuerpo a HTML seguro,
 * con bloques destacados e ids en los subtítulos.
 */
final class RenderizadorMarkdown
{
    /**
     * Acepta sangría antes del `>` (por si alguien lo pone dentro de una lista)
     * y exige el marcador al inicio de la línea de bloque.
     */
    private const BLOQUE = '/^[ \t]*> \[!(NOTA|CONSEJO|AVISO|REGLA)\][ \t]*\n((?:^[ \t]*>.*\n?)*)/m';

    /**
     * @var array<string, array{mtime: int, size: int, cuerpo: string, html: array<string, string>, subtitulos: array<string, list<array{nivel: int, texto: string, ancla: string}>|null>}>
     */
    private static array $archivoCache = [];

    /**
     * @return array{meta: array<string, mixed>, cuerpo: string}
     */
    public static function separar(string $markdown): array
    {
        $markdown = str_replace("\r\n", "\n", $markdown);

        try {
            $parseado = (new FrontMatterParser(new SymfonyYamlFrontMatterParser()))->parse($markdown);
        } catch (InvalidFrontMatterException $excepcion) {
            throw $excepcion;
        }

        $meta = $parseado->getFrontMatter();

        return [
            'meta' => is_array($meta) ? $meta : [],
            'cuerpo' => $parseado->getContent(),
        ];
    }

    /**
     * Cuerpo Markdown de un archivo, con caché por ruta y fecha de modificación.
     */
    public static function cuerpoDeArchivo(string $ruta): string
    {
        return self::entradaDeArchivo($ruta)['cuerpo'];
    }

    /**
     * HTML y subtítulos de un archivo (una sola pasada, cacheada por petición).
     *
     * @return array{html: string, subtitulos: list<array{nivel: int, texto: string, ancla: string}>}
     */
    public static function renderDeArchivo(string $ruta, string $capitulo, bool $paraPdf = false): array
    {
        $entrada = self::entradaDeArchivo($ruta);
        $claveHtml = $paraPdf ? 'pdf' : 'web';

        if (! isset($entrada['html'][$claveHtml])) {
            $render = self::render($entrada['cuerpo'], $capitulo, $paraPdf);
            self::$archivoCache[$ruta]['html'][$claveHtml] = $render['html'];
            self::$archivoCache[$ruta]['subtitulos'][$claveHtml] = $render['subtitulos'];
            $entrada = self::$archivoCache[$ruta];
        }

        return [
            'html' => $entrada['html'][$claveHtml],
            'subtitulos' => $entrada['subtitulos'][$claveHtml] ?? [],
        ];
    }

    /**
     * @return array{html: string, subtitulos: list<array{nivel: int, texto: string, ancla: string}>}
     */
    public static function render(string $cuerpo, string $capitulo, bool $paraPdf = false): array
    {
        $cuerpo = str_replace("\r\n", "\n", $cuerpo);
        [$conMarcadores, $bloques] = self::extraerBloques($cuerpo);

        $html = Str::markdown($conMarcadores, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
        $html = self::restaurarBloques($html, $bloques);
        [$html, $subtitulos] = self::anclarSubtitulos($html);
        $html = Pagina::reescribirImagenes($html, $capitulo, $paraPdf);

        return ['html' => $html, 'subtitulos' => $subtitulos];
    }

    public static function aHtml(string $cuerpo, string $capitulo, bool $paraPdf = false): string
    {
        return self::render($cuerpo, $capitulo, $paraPdf)['html'];
    }

    /**
     * @param  array<string, true>  $usados
     */
    public static function anclaDe(string $texto, array &$usados): string
    {
        $base = Str::slug($texto) ?: 'seccion';
        $ancla = $base;
        $n = 2;

        while (isset($usados[$ancla])) {
            $ancla = $base.'-'.$n;
            $n++;
        }

        $usados[$ancla] = true;

        return $ancla;
    }

    /**
     * @return array{mtime: int, size: int, cuerpo: string, html: array<string, string>, subtitulos: array<string, list<array{nivel: int, texto: string, ancla: string}>|null>}
     */
    private static function entradaDeArchivo(string $ruta): array
    {
        clearstatcache(true, $ruta);
        $mtime = is_file($ruta) ? (filemtime($ruta) ?: 0) : 0;
        $size = is_file($ruta) ? (filesize($ruta) ?: 0) : 0;

        if (
            ! isset(self::$archivoCache[$ruta])
            || self::$archivoCache[$ruta]['mtime'] !== $mtime
            || self::$archivoCache[$ruta]['size'] !== $size
        ) {
            $cuerpo = is_file($ruta)
                ? self::separar((string) file_get_contents($ruta))['cuerpo']
                : '';

            self::$archivoCache[$ruta] = [
                'mtime' => $mtime,
                'size' => $size,
                'cuerpo' => $cuerpo,
                'html' => [],
                'subtitulos' => [],
            ];
        }

        return self::$archivoCache[$ruta];
    }

    /**
     * @return array{0: string, 1: array<string, string>}
     */
    private static function extraerBloques(string $markdown): array
    {
        $bloques = [];
        $indice = 0;

        $conMarcadores = (string) preg_replace_callback(
            self::BLOQUE,
            function (array $coincidencia) use (&$bloques, &$indice): string {
                $tipo = strtolower($coincidencia[1]);
                $interior = preg_replace('/^[ \t]*> ?/m', '', rtrim($coincidencia[2]));
                $clave = 'GUIA_BLOQUE_'.$indice;
                $indice++;

                $etiqueta = match ($tipo) {
                    'nota' => 'Nota',
                    'consejo' => 'Consejo',
                    'aviso' => 'Aviso',
                    default => 'Regla',
                };

                $cuerpoHtml = filled($interior)
                    ? Str::markdown((string) $interior, [
                        'html_input' => 'strip',
                        'allow_unsafe_links' => false,
                    ])
                    : '';

                $bloques[$clave] = '<aside class="guia-bloque guia-bloque--'.$tipo.'" data-tipo="'.$tipo.'">'
                    .'<p class="guia-bloque__etiqueta">'.$etiqueta.'</p>'
                    .'<div class="guia-bloque__cuerpo">'.$cuerpoHtml.'</div>'
                    .'</aside>';

                return "\n\n{$clave}\n\n";
            },
            $markdown,
        );

        return [$conMarcadores, $bloques];
    }

    /**
     * @param  array<string, string>  $bloques
     */
    private static function restaurarBloques(string $html, array $bloques): string
    {
        foreach ($bloques as $clave => $bloque) {
            // Callback: el reemplazo de preg_replace interpretaría $10 / \1 del HTML.
            $html = (string) preg_replace_callback(
                '/<p>\s*'.preg_quote($clave, '/').'\s*<\/p>/',
                fn (): string => $bloque,
                $html,
            );
        }

        return $html;
    }

    /**
     * @return array{0: string, 1: list<array{nivel: int, texto: string, ancla: string}>}
     */
    private static function anclarSubtitulos(string $html): array
    {
        $usados = [];
        $subtitulos = [];

        $html = (string) preg_replace_callback(
            '/<(h[23])>(.*?)<\/\1>/is',
            function (array $coincidencia) use (&$usados, &$subtitulos): string {
                $texto = trim(html_entity_decode(strip_tags($coincidencia[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $ancla = self::anclaDe($texto, $usados);
                $subtitulos[] = [
                    'nivel' => (int) $coincidencia[1][1],
                    'texto' => $texto,
                    'ancla' => $ancla,
                ];

                return '<'.$coincidencia[1].' id="'.e($ancla).'">'.$coincidencia[2].'</'.$coincidencia[1].'>';
            },
            $html,
        );

        return [$html, $subtitulos];
    }
}

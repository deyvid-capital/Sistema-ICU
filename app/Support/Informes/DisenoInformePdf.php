<?php

namespace App\Support\Informes;

/**
 * Papel, orientación, tamaño de letra y ancho de cada columna del PDF de un
 * informe, calculados a partir de lo que realmente se va a imprimir.
 *
 * Se mide cuántos caracteres necesita cada columna (cabecera y contenido) y se
 * elige, en este orden, la primera combinación en la que todo entra sin
 * apretarse: carta vertical, carta horizontal y oficio horizontal, bajando la
 * letra de a medio punto. Los márgenes son los mismos en todos los informes.
 */
final readonly class DisenoInformePdf
{
    /**
     * Márgenes de la hoja en milímetros (abajo queda sitio para el pie).
     *
     * @var array{arriba: float, derecha: float, abajo: float, izquierda: float}
     */
    public const MARGENES = ['arriba' => 15, 'derecha' => 15, 'abajo' => 18, 'izquierda' => 15];

    /**
     * Ancho y alto de cada papel en milímetros.
     *
     * @var array<string, array{0: float, 1: float}>
     */
    private const PAPELES = [
        'Letter' => [215.9, 279.4],
        'Legal' => [215.9, 355.6],
    ];

    /**
     * Combinaciones que se prueban en orden: [papel, horizontal, letras en pt].
     *
     * @var list<array{0: string, 1: bool, 2: list<float>}>
     */
    private const CANDIDATOS = [
        ['Letter', false, [9.0, 8.5, 8.0]],
        ['Letter', true, [9.0, 8.5, 8.0, 7.5]],
        ['Legal', true, [8.5, 8.0, 7.5, 7.0]],
    ];

    /**
     * Si nada entra, oficio horizontal con esta letra: los textos largos pasan
     * a la línea siguiente dentro de su celda.
     */
    private const LETRA_MINIMA = 6.5;

    private const MILIMETROS_POR_PUNTO = 0.3528;

    /**
     * Relleno horizontal de una celda (izquierda + derecha) y un pequeño
     * margen de seguridad, en milímetros.
     */
    private const RELLENO_DE_CELDA = 3.8;

    /**
     * Las cabeceras van en negrita, algo más anchas.
     */
    private const FACTOR_NEGRITA = 1.08;

    /**
     * Límites del ancho de una columna, en em (el ancho de la «M»): ni tan
     * angosta que parta palabras cortas, ni tan ancha que un texto suelto le
     * quite sitio a las demás.
     */
    private const MINIMO_EN_EM = 2.5;

    private const MAXIMO_EN_EM = 22.0;

    /**
     * Las celdas más largas que este percentil pasan a varias líneas en vez de
     * ensanchar toda la columna.
     */
    private const PERCENTIL = 0.85;

    /**
     * Hasta este ancho una palabra (un código, un correo corto) nunca se parte:
     * la columna se ensancha lo necesario para que entre entera.
     */
    private const PALABRA_SIN_PARTIR_EN_EM = 14.0;

    /**
     * @param  list<float>  $anchos  Porcentaje del ancho de la tabla para cada columna.
     * @param  list<'left'|'center'|'right'>  $alineaciones
     */
    private function __construct(
        public string $papel,
        public bool $horizontal,
        public float $tamanoDeLetra,
        public array $anchos,
        public array $alineaciones,
    ) {}

    /**
     * @param  list<string>  $cabeceras
     * @param  list<list<string>>  $filas  Celdas ya convertidas a texto.
     */
    public static function calcular(array $cabeceras, array $filas): self
    {
        $ems = [];
        $alineaciones = [];

        foreach (array_values($cabeceras) as $indice => $cabecera) {
            $celdas = array_column($filas, $indice);
            $ems[] = self::emsDeColumna($cabecera, $celdas);
            $alineaciones[] = self::alineacionDe($celdas);
        }

        [$papel, $horizontal, $letra] = self::elegirHoja($ems);

        $anchosEnMilimetros = array_map(fn (float $em): float => self::anchoDeColumna($em, $letra), $ems);
        $total = array_sum($anchosEnMilimetros) ?: 1;

        return new self(
            papel: $papel,
            horizontal: $horizontal,
            tamanoDeLetra: $letra,
            anchos: array_map(fn (float $ancho): float => round($ancho / $total * 100, 2), $anchosEnMilimetros),
            alineaciones: $alineaciones,
        );
    }

    /**
     * Ancho útil de la hoja (sin márgenes), en milímetros.
     */
    public static function anchoUtil(string $papel, bool $horizontal): float
    {
        [$ancho, $alto] = self::PAPELES[$papel];

        return ($horizontal ? $alto : $ancho) - self::MARGENES['izquierda'] - self::MARGENES['derecha'];
    }

    /**
     * @param  list<float>  $ems
     * @return array{0: string, 1: bool, 2: float}
     */
    private static function elegirHoja(array $ems): array
    {
        foreach (self::CANDIDATOS as [$papel, $horizontal, $letras]) {
            foreach ($letras as $letra) {
                $necesario = array_sum(array_map(fn (float $em): float => self::anchoDeColumna($em, $letra), $ems));

                if ($necesario <= self::anchoUtil($papel, $horizontal)) {
                    return [$papel, $horizontal, $letra];
                }
            }
        }

        return ['Legal', true, self::LETRA_MINIMA];
    }

    private static function anchoDeColumna(float $em, float $letra): float
    {
        return $em * $letra * self::MILIMETROS_POR_PUNTO + self::RELLENO_DE_CELDA;
    }

    /**
     * La cabecera puede ocupar dos líneas y el contenido varias, pero sin
     * partir ninguna palabra (salvo las larguísimas).
     *
     * @param  list<string>  $celdas
     */
    private static function emsDeColumna(string $cabecera, array $celdas): float
    {
        $deCabecera = self::FACTOR_NEGRITA * max(self::palabraMasAncha($cabecera), self::ancho($cabecera) / 2);

        $lineas = array_map(self::lineaMasAncha(...), $celdas);
        sort($lineas);
        $deContenido = $lineas === [] ? 0.0 : $lineas[(int) floor((count($lineas) - 1) * self::PERCENTIL)];

        $palabras = array_map(self::palabraMasAncha(...), $celdas);
        $sinPartir = min(self::PALABRA_SIN_PARTIR_EN_EM, $palabras === [] ? 0.0 : max($palabras));

        return max(self::MINIMO_EN_EM, $sinPartir, min(self::MAXIMO_EN_EM, max($deCabecera, $deContenido)));
    }

    private static function lineaMasAncha(string $texto): float
    {
        return max(array_map(self::ancho(...), explode("\n", $texto)));
    }

    private static function palabraMasAncha(string $texto): float
    {
        return max(array_map(self::ancho(...), preg_split('/\s+/u', $texto) ?: ['']));
    }

    /**
     * Ancho aproximado de un texto en Arial, en em: las mayúsculas ocupan
     * bastante más que las minúsculas, y los espacios y signos, menos.
     */
    private static function ancho(string $texto): float
    {
        $ancho = 0.0;

        foreach (mb_str_split($texto) as $caracter) {
            $ancho += match (true) {
                $caracter === ' ' => 0.28,
                in_array($caracter, ['M', 'W', 'm', 'w', '@'], true) => 0.85,
                mb_strtoupper($caracter) === $caracter && mb_strtolower($caracter) !== $caracter => 0.68,
                ctype_digit($caracter) => 0.56,
                in_array($caracter, ['i', 'j', 'l', 'í', 'I', '.', ',', ':', ';', '|', '!', '\'', '(', ')', '/', '-', 'f', 't', 'r'], true) => 0.3,
                default => 0.53,
            };
        }

        return $ancho;
    }

    /**
     * Números a la derecha y fechas centradas; el resto, a la izquierda.
     *
     * @param  list<string>  $celdas
     * @return 'left'|'center'|'right'
     */
    private static function alineacionDe(array $celdas): string
    {
        $conValor = array_filter($celdas, fn (string $celda): bool => $celda !== '');

        if ($conValor === []) {
            return 'left';
        }

        return match (true) {
            self::todasCumplen($conValor, '/^-?\d+([.,]\d+)?$/') => 'right',
            self::todasCumplen($conValor, '#^\d{2}/\d{2}/\d{4}$#') => 'center',
            default => 'left',
        };
    }

    /**
     * @param  array<int, string>  $celdas
     */
    private static function todasCumplen(array $celdas, string $patron): bool
    {
        foreach ($celdas as $celda) {
            if (preg_match($patron, $celda) !== 1) {
                return false;
            }
        }

        return true;
    }
}

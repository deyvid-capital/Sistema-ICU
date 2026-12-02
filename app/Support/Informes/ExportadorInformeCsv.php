<?php

namespace App\Support\Informes;

use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga un informe del Centro de Informes como CSV, en una sola petición.
 *
 * Sigue las reglas de ExportadorActividadCsv (BOM, `;`, sin escapado con barra
 * invertida) y toma cabeceras y celdas de las mismas ColumnaDeInforme que la
 * tabla. Las filas se emiten según se leen: con una LazyCollection el consumo
 * de memoria no depende del tamaño del informe.
 */
class ExportadorInformeCsv
{
    /**
     * Punto y coma: Excel en configuración regional es-ES usa la coma como
     * separador decimal y abriría el archivo en una sola columna.
     */
    private const SEPARADOR = ';';

    /**
     * Un texto que empieza así se ejecutaría como fórmula al abrirlo en Excel.
     *
     * @var list<string>
     */
    private const INICIOS_DE_FORMULA = ['=', '+', '-', '@', "\t", "\r"];

    /**
     * @param  list<ColumnaDeInforme>  $columnas
     * @param  iterable<Model|array<string, mixed>>  $filas
     */
    public function descargar(string $informe, array $columnas, iterable $filas): StreamedResponse
    {
        return response()->streamDownload(function () use ($columnas, $filas): void {
            $salida = fopen('php://output', 'w');

            // Excel solo interpreta el acento y la eñe si el archivo abre con BOM.
            fwrite($salida, "\xEF\xBB\xBF");

            fputcsv($salida, $this->cabeceras($columnas), self::SEPARADOR, escape: '');

            foreach ($filas as $fila) {
                fputcsv($salida, $this->fila($columnas, $fila), self::SEPARADOR, escape: '');
            }

            fclose($salida);
        }, $this->nombreDeArchivo($informe), [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * `informe-<nombre>-<aaaa-mm-dd-HHmm>.csv`, en hora de Bolivia.
     */
    public function nombreDeArchivo(string $informe): string
    {
        return 'informe-'.$informe.'-'.now()
            ->timezone(config('app.display_timezone'))
            ->format('Y-m-d-Hi').'.csv';
    }

    /**
     * @param  list<ColumnaDeInforme>  $columnas
     * @return list<string>
     */
    public function cabeceras(array $columnas): array
    {
        return array_map(fn (ColumnaDeInforme $columna): string => $columna->etiqueta, $columnas);
    }

    /**
     * @param  list<ColumnaDeInforme>  $columnas
     * @param  Model|array<string, mixed>  $fila
     * @return list<string|int|float>
     */
    public function fila(array $columnas, Model|array $fila): array
    {
        return array_map(
            fn (ColumnaDeInforme $columna): string|int|float => $this->protegerFormula($columna->textoDe($fila)),
            $columnas,
        );
    }

    /**
     * Antepone un apóstrofo a los textos que Excel tomaría por fórmula (lo mismo
     * que `preventFormulaInjection()` de los exportadores de Filament). Los
     * números se dejan tal cual: un «-3» numérico no es una fórmula.
     */
    public function protegerFormula(string|int|float $valor): string|int|float
    {
        if (! is_string($valor) || $valor === '') {
            return $valor;
        }

        return in_array($valor[0], self::INICIOS_DE_FORMULA, true) ? "'".$valor : $valor;
    }
}

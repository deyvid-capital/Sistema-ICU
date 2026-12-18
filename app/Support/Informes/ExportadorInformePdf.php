<?php

namespace App\Support\Informes;

use App\Services\Pdf\BrowsershotPdfFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Browsershot\Browsershot;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga un informe del Centro de Informes como PDF, con las mismas
 * columnas y filas que el CSV (ColumnaDeInforme).
 *
 * El papel, la orientación, la letra y el ancho de cada columna salen de
 * DisenoInformePdf; márgenes, colores y tipografía son los mismos para todos
 * los informes. La cabecera de la tabla se repite en cada página y el pie
 * lleva el nombre del informe y «Página X de Y».
 */
class ExportadorInformePdf
{
    /**
     * Más filas que esto ya no se leen en papel: mejor filtrar o usar el CSV.
     */
    public const MAXIMO_DE_FILAS = 2000;

    public const VISTA = 'PlantillasPdf.InformeTabla';

    public function __construct(private BrowsershotPdfFactory $pdf) {}

    /**
     * @param  array{titulo: string, subtitulo: ?string, filtros: list<string>}  $encabezado
     * @param  list<ColumnaDeInforme>  $columnas
     * @param  iterable<Model|array<string, mixed>>  $filas
     */
    public function descargar(string $informe, array $encabezado, array $columnas, iterable $filas): StreamedResponse
    {
        $datos = $this->datos($encabezado, $columnas, $filas);
        $diseno = $datos['diseno'];

        $contenido = $this->pdf->fromView(self::VISTA, $datos, function (Browsershot $hoja) use ($diseno, $encabezado): void {
            $hoja
                ->format($diseno->papel)
                ->landscape($diseno->horizontal)
                ->margins(...array_values(DisenoInformePdf::MARGENES))
                ->showBrowserHeaderAndFooter()
                ->hideHeader()
                ->footerHtml($this->pieDePagina($encabezado['titulo']));
        });

        return response()->streamDownload(function () use ($contenido): void {
            echo $contenido;
        }, $this->nombreDeArchivo($informe), [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Todo lo que necesita la vista, con las celdas ya convertidas a texto.
     *
     * @param  array{titulo: string, subtitulo: ?string, filtros: list<string>}  $encabezado
     * @param  list<ColumnaDeInforme>  $columnas
     * @param  iterable<Model|array<string, mixed>>  $filas
     * @return array{titulo: string, subtitulo: ?string, filtros: list<string>, generado: string, generadoPor: ?string, cabeceras: list<string>, filas: list<list<string>>, diseno: DisenoInformePdf}
     */
    public function datos(array $encabezado, array $columnas, iterable $filas): array
    {
        $cabeceras = array_map(fn (ColumnaDeInforme $columna): string => $columna->etiqueta, $columnas);
        $celdas = [];

        foreach ($filas as $fila) {
            $celdas[] = array_map(fn (ColumnaDeInforme $columna): string => (string) $columna->textoDe($fila), $columnas);
        }

        return [
            'titulo' => $encabezado['titulo'],
            'subtitulo' => $encabezado['subtitulo'],
            'filtros' => $encabezado['filtros'],
            'generado' => now()->timezone(config('app.display_timezone'))->format('d/m/Y H:i'),
            'generadoPor' => auth()->user()?->name,
            'cabeceras' => $cabeceras,
            'filas' => $celdas,
            'diseno' => DisenoInformePdf::calcular($cabeceras, $celdas),
        ];
    }

    /**
     * `informe-<nombre>-<aaaa-mm-dd-HHmm>.pdf`, en hora de Bolivia.
     */
    public function nombreDeArchivo(string $informe): string
    {
        return 'informe-'.$informe.'-'.now()
            ->timezone(config('app.display_timezone'))
            ->format('Y-m-d-Hi').'.pdf';
    }

    /**
     * Chrome dibuja el pie fuera de la página: no hereda estilos y necesita
     * los suyos en línea. `pageNumber` y `totalPages` los rellena él.
     */
    private function pieDePagina(string $titulo): string
    {
        $margen = DisenoInformePdf::MARGENES['izquierda'];

        return '<div style="box-sizing:border-box;width:100%;padding:0 '.$margen.'mm;'
            .'font-family:Arial,Helvetica,sans-serif;font-size:7pt;color:#6b7280;">'
            .'<div style="display:flex;justify-content:space-between;padding-top:2mm;border-top:0.5pt solid #d0d7e2;">'
            .'<span>Capital SAFI · Centro de Informes · '.e($titulo).'</span>'
            .'<span>Página <span class="pageNumber"></span> de <span class="totalPages"></span></span>'
            .'</div></div>';
    }
}

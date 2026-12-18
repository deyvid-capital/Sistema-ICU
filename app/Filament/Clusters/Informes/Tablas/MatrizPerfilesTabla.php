<?php

namespace App\Filament\Clusters\Informes\Tablas;

use App\Filament\Clusters\Informes\Pages\InformeMatrizPerfiles;
use App\Support\Informes\ColumnaDeInforme;
use App\Support\MatrizPerfiles\ExportadorMatrizPerfilesXlsx;
use App\Support\MatrizPerfiles\MatrizPerfiles;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Vista previa de la matriz de perfiles: una fila por cargo con sus accesos y
 * su software. La descarga es el mismo Excel de siempre (ExportadorMatrizPerfilesXlsx)
 * o un PDF con lo que se ve en pantalla.
 */
class MatrizPerfilesTabla extends TablaDeInforme
{
    protected static string $pagina = InformeMatrizPerfiles::class;

    protected static bool $conRegistrosPropios = true;

    /**
     * La matriz se calcula una vez por petición.
     *
     * @var list<array{cargo: string, accesos: list<string>, software: list<string>}>|null
     */
    protected ?array $perfiles = null;

    public static function getEtiqueta(): string
    {
        return 'Perfiles por cargo';
    }

    public static function getIcono(): Heroicon
    {
        return Heroicon::OutlinedTableCells;
    }

    protected function nombreDeArchivo(): string
    {
        return 'matriz-de-perfiles';
    }

    public function columnas(): array
    {
        return [
            ColumnaDeInforme::make('cargo', 'Cargo')->buscable(),
            ColumnaDeInforme::make('accesos', 'Accesos')->lista(),
            ColumnaDeInforme::make('software', 'Software')->lista(),
        ];
    }

    protected function registros(?array $filtros, ?string $busqueda): array
    {
        $perfiles = $this->perfiles ??= $this->calcularPerfiles();

        if (blank($busqueda)) {
            return $perfiles;
        }

        return array_values(array_filter(
            $perfiles,
            fn (array $perfil): bool => Str::contains(Str::ascii(Str::lower($perfil['cargo'])), Str::ascii(Str::lower($busqueda))),
        ));
    }

    protected function accionesDeDescarga(): array
    {
        return [
            Action::make('descargarExcel')
                ->label('Descargar Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->visible(fn (): bool => static::puedeDescargar())
                ->action(fn (): StreamedResponse => $this->descargarExcel()),
            $this->descargarPdfAction(),
        ];
    }

    /**
     * No depende de la búsqueda: siempre resume todos los cargos.
     */
    protected function descargarExcel(): StreamedResponse
    {
        abort_unless(static::puedeDescargar(), 403);

        $this->auditarDescarga('Excel', count($this->registros(null, null)));

        return app(ExportadorMatrizPerfilesXlsx::class)->descargar();
    }

    protected function filtrosAplicados(): array
    {
        return [];
    }

    /**
     * @return list<array{cargo: string, accesos: list<string>, software: list<string>}>
     */
    private function calcularPerfiles(): array
    {
        $matriz = new MatrizPerfiles;
        $cabeceras = $matriz->cabeceras();
        $finDeAccesos = 1 + $matriz->cantidadDeColumnasDeAccesos();

        return array_map(function (array $fila) use ($cabeceras, $finDeAccesos): array {
            $celdas = [];

            foreach ($fila as $indice => $valor) {
                if ($indice > 0 && $valor !== MatrizPerfiles::VACIO) {
                    $celdas[$indice < $finDeAccesos ? 'accesos' : 'software'][] = "{$cabeceras[$indice]}: {$valor}";
                }
            }

            return [
                'cargo' => $fila[0],
                'accesos' => $celdas['accesos'] ?? [],
                'software' => $celdas['software'] ?? [],
            ];
        }, $matriz->filas());
    }
}

<?php

namespace Tests\Feature\Informes;

use App\Enums\DominioActividad;
use App\Filament\Clusters\Informes\Tablas\MatrizPerfilesTabla;
use App\Filament\Clusters\Informes\Tablas\PersonalTabla;
use App\Models\Area;
use App\Services\Pdf\BrowsershotPdfFactory;
use App\Support\Informes\ColumnaDeInforme;
use App\Support\Informes\DisenoInformePdf;
use App\Support\Informes\ExportadorInformePdf;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Informes\Concerns\PreparaInformes;
use Tests\TestCase;

class DescargaPdfInformesTest extends TestCase
{
    use PreparaInformes;
    use RefreshDatabase;

    /**
     * Datos con los que se pidió el último PDF (la vista no se convierte de verdad).
     *
     * @var array<string, mixed>|null
     */
    private ?array $datosDelPdf = null;

    private ?string $vistaDelPdf = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(BrowsershotPdfFactory::class, function ($mock): void {
            $mock->shouldReceive('fromView')
                ->andReturnUsing(function (string $vista, array $datos): string {
                    $this->vistaDelPdf = $vista;
                    $this->datosDelPdf = $datos;

                    return '%PDF-1.4 contenido-de-prueba';
                });
        });
    }

    private function accionDescargarPdf(): TestAction
    {
        return TestAction::make('descargarPdf')->table();
    }

    /**
     * @return array{name: string, content: string}
     */
    private function descargarPdf(Testable $componente): array
    {
        $descarga = $componente->callAction($this->accionDescargarPdf())->effects['download'] ?? null;

        $this->assertNotNull($descarga, 'La acción no produjo ninguna descarga.');

        return ['name' => $descarga['name'], 'content' => base64_decode($descarga['content'])];
    }

    public function test_el_boton_descargar_pdf_solo_aparece_con_el_permiso_export(): void
    {
        $this->entrarCon(['View:InformePersonal']);

        Livewire::test(PersonalTabla::class)->assertActionHidden($this->accionDescargarPdf());

        $this->entrarCon(['View:InformePersonal', 'Export:InformePersonal']);

        Livewire::test(PersonalTabla::class)->assertActionVisible($this->accionDescargarPdf());
    }

    public function test_descarga_un_pdf_con_las_columnas_y_filas_filtradas(): void
    {
        $this->entrarCon(['View:InformePersonal', 'Export:InformePersonal']);

        $finanzas = Area::factory()->create(['area' => 'Finanzas']);
        $legal = Area::factory()->create(['area' => 'Legal']);
        $this->personaActiva(['name' => 'De Finanzas', 'id_area' => $finanzas->id_area]);
        $this->personaActiva(['name' => 'De Legal', 'id_area' => $legal->id_area]);

        $pdf = $this->descargarPdf(Livewire::test(PersonalTabla::class)->filterTable('area', [$finanzas->id_area]));

        $this->assertMatchesRegularExpression('/^informe-personal-\d{4}-\d{2}-\d{2}-\d{4}\.pdf$/', $pdf['name']);
        $this->assertStringStartsWith('%PDF', $pdf['content']);

        $this->assertSame(ExportadorInformePdf::VISTA, $this->vistaDelPdf);
        $this->assertSame('Personal', $this->datosDelPdf['titulo']);
        $this->assertSame(PersonalTabla::getEtiqueta(), $this->datosDelPdf['subtitulo']);
        $this->assertSame(
            ['Nombre completo', 'Carnet', 'Correo', 'Celular', 'Área', 'Cargo', 'Estado', 'Fecha de alta', 'Fecha de baja'],
            $this->datosDelPdf['cabeceras'],
        );
        $this->assertSame(['De Finanzas'], array_column($this->datosDelPdf['filas'], 0));
        $this->assertStringContainsString('Finanzas', implode(' ', $this->datosDelPdf['filtros']));
        $this->assertInstanceOf(DisenoInformePdf::class, $this->datosDelPdf['diseno']);
    }

    public function test_la_descarga_pdf_queda_en_el_registro_de_actividad(): void
    {
        $usuario = $this->entrarCon(['View:InformePersonal', 'Export:InformePersonal']);

        $this->personaActiva();

        $this->descargarPdf(Livewire::test(PersonalTabla::class));

        $registro = Activity::query()->where('log_name', DominioActividad::Informes->value)->sole();

        $this->assertTrue($registro->causer->is($usuario));
        $this->assertSame('PDF', $registro->properties['formato']);
        $this->assertSame(1, $registro->properties['filas']);
    }

    public function test_sin_datos_no_genera_pdf_y_avisa(): void
    {
        $this->entrarCon(['View:InformePersonal', 'Export:InformePersonal']);

        $componente = Livewire::test(PersonalTabla::class)
            ->callAction($this->accionDescargarPdf())
            ->assertNotified('No hay datos con estos filtros');

        $this->assertArrayNotHasKey('download', $componente->effects);
        $this->assertNull($this->vistaDelPdf);
        $this->assertSame(0, Activity::query()->where('log_name', DominioActividad::Informes->value)->count());
    }

    public function test_la_matriz_de_perfiles_tambien_se_descarga_en_pdf(): void
    {
        $this->entrarCon(['View:InformeMatrizPerfiles', 'Export:InformeMatrizPerfiles']);

        $this->personaActiva();

        Livewire::test(MatrizPerfilesTabla::class)
            ->assertActionVisible(TestAction::make('descargarExcel')->table())
            ->assertActionVisible($this->accionDescargarPdf());
    }

    public function test_la_plantilla_muestra_cabecera_resumen_y_celdas_escapadas(): void
    {
        $this->entrarCon([]);

        $columnas = [
            ColumnaDeInforme::make('nombre', 'Nombre'),
            ColumnaDeInforme::make('accesos', 'Accesos')->lista(),
        ];

        $datos = app(ExportadorInformePdf::class)->datos(
            ['titulo' => 'Personal', 'subtitulo' => 'Personas registradas', 'filtros' => ['Área: Finanzas']],
            $columnas,
            [['nombre' => '<b>Ana</b>', 'accesos' => ['VPN', 'Daza']], ['nombre' => 'Luis', 'accesos' => []]],
        );

        $html = view(ExportadorInformePdf::VISTA, $datos)->render();

        $this->assertStringContainsString('Centro de Informes', $html);
        $this->assertStringContainsString('Personas registradas', $html);
        $this->assertStringContainsString('Área: Finanzas', $html);
        $this->assertStringContainsString('&lt;b&gt;Ana&lt;/b&gt;', $html);
        $this->assertStringContainsString('VPN<br />', $html);
        $this->assertStringContainsString('<span class="vacio">—</span>', $html);
    }
}

<?php

namespace Tests\Feature\Pdf;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Las observaciones son texto simple: en el PDF se escapan y conservan los
 * saltos de línea.
 */
class ObservacionesEnPlantillasTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function plantillas(): array
    {
        return [
            'entrega de equipo' => ['PlantillasPdf.FormEntrega'],
            'recepción de equipo' => ['PlantillasPdf.FormRecepcion'],
            'entrega de celular' => ['PlantillasPdf.FormEntregaCelular'],
            'recepción de celular' => ['PlantillasPdf.FormRecepcionCelular'],
        ];
    }

    #[DataProvider('plantillas')]
    public function test_las_observaciones_se_escapan_y_conservan_los_saltos_de_linea(string $plantilla): void
    {
        $html = view($plantilla, [
            'documento' => ['observaciones' => "Pantalla rayada <b>leve</b>\nSin cargador"],
        ])->render();

        $this->assertStringContainsString('Pantalla rayada &lt;b&gt;leve&lt;/b&gt;<br />', $html);
        $this->assertStringContainsString('Sin cargador', $html);
        $this->assertStringNotContainsString('<b>leve</b>', $html);
    }
}

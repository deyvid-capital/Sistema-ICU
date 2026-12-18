<?php

namespace Tests\Unit\Pdf;

use App\Support\Informes\DisenoInformePdf;
use PHPUnit\Framework\TestCase;

class DisenoInformePdfTest extends TestCase
{
    public function test_pocas_columnas_cortas_van_en_carta_vertical_con_letra_grande(): void
    {
        $diseno = DisenoInformePdf::calcular(
            ['Cargo', 'Personas'],
            [['Analista', '3'], ['Contadora', '1']],
        );

        $this->assertSame('Letter', $diseno->papel);
        $this->assertFalse($diseno->horizontal);
        $this->assertSame(9.0, $diseno->tamanoDeLetra);
    }

    public function test_muchas_columnas_pasan_a_horizontal(): void
    {
        $cabeceras = ['Nombre completo', 'Carnet', 'Correo', 'Celular', 'Área', 'Cargo', 'Estado', 'Fecha de alta', 'Fecha de baja'];
        $fila = ['Jorge Julio Wálter Quintanilla Nielsen', '2338996 LP', 'jorge@capitalsafi.com', '+591 69711132', 'Inversiones Alternativas', 'Vicepresidente de Inversiones Alternativas', 'Activo', '01/01/2008', ''];

        $diseno = DisenoInformePdf::calcular($cabeceras, array_fill(0, 10, $fila));

        $this->assertTrue($diseno->horizontal);
        $this->assertGreaterThanOrEqual(7.0, $diseno->tamanoDeLetra);
    }

    public function test_si_nada_entra_usa_oficio_horizontal_con_la_letra_minima(): void
    {
        $cabeceras = array_map(fn (int $indice): string => "Columna {$indice}", range(1, 20));
        $fila = array_fill(0, 20, str_repeat('Texto largo ', 6));

        $diseno = DisenoInformePdf::calcular($cabeceras, [$fila]);

        $this->assertSame('Legal', $diseno->papel);
        $this->assertTrue($diseno->horizontal);
        $this->assertSame(6.5, $diseno->tamanoDeLetra);
    }

    public function test_los_anchos_suman_el_cien_por_ciento_y_siguen_al_contenido(): void
    {
        $diseno = DisenoInformePdf::calcular(
            ['Estado', 'Descripción'],
            [['Activo', 'Una descripción bastante más larga que el estado']],
        );

        $this->assertEqualsWithDelta(100.0, array_sum($diseno->anchos), 0.05);
        $this->assertGreaterThan($diseno->anchos[0], $diseno->anchos[1]);
    }

    public function test_una_palabra_corta_nunca_queda_mas_ancha_que_su_columna(): void
    {
        $diseno = DisenoInformePdf::calcular(
            ['Tag', 'Detalle'],
            [['H64M72WH9D', str_repeat('palabra ', 40)]],
        );

        $anchoUtil = DisenoInformePdf::anchoUtil($diseno->papel, $diseno->horizontal);
        $anchoDelCodigo = $anchoUtil * $diseno->anchos[0] / 100;

        // 10 mayúsculas y cifras a la letra elegida, más el relleno de la celda.
        $this->assertGreaterThan(10 * 0.62 * $diseno->tamanoDeLetra * 0.3528, $anchoDelCodigo);
    }

    public function test_numeros_a_la_derecha_fechas_al_centro_y_texto_a_la_izquierda(): void
    {
        $diseno = DisenoInformePdf::calcular(
            ['Cantidad', 'Fecha', 'Nombre', 'Vacía'],
            [['12', '01/02/2026', 'Ana', ''], ['3', '', 'Luis', '']],
        );

        $this->assertSame(['right', 'center', 'left', 'left'], $diseno->alineaciones);
    }
}

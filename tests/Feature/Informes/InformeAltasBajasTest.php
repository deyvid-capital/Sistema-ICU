<?php

namespace Tests\Feature\Informes;

use App\Filament\Clusters\Informes\Pages\InformeAltasBajas;
use App\Filament\Clusters\Informes\Tablas\AltasBajasTabla;
use App\Models\Area;
use App\Models\Movimiento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Informes\Concerns\PreparaInformes;
use Tests\TestCase;

class InformeAltasBajasTest extends TestCase
{
    use PreparaInformes;
    use RefreshDatabase;

    public function test_la_pagina_abre_con_permiso_y_sin_el_responde_403(): void
    {
        $this->entrarCon(['View:InformeAltasBajas']);
        $this->get(InformeAltasBajas::getUrl(panel: 'admin'))->assertOk()->assertSee('Para qué sirve:');

        $this->entrarCon([]);
        $this->get(InformeAltasBajas::getUrl(panel: 'admin'))->assertForbidden();
        Livewire::test(AltasBajasTabla::class)->assertForbidden();
    }

    public function test_por_defecto_muestra_solo_los_movimientos_del_mes_actual(): void
    {
        $this->entrarCon(['View:InformeAltasBajas']);

        $persona = $this->personaActiva([], now()->subMonths(3));
        $antiguo = $persona->movimientos()->sole();
        $deEsteMes = Movimiento::factory()->baja()->create(['usuario_id' => $persona->id, 'fecha' => today()->startOfMonth()]);

        Livewire::test(AltasBajasTabla::class)
            ->assertCanSeeTableRecords([$deEsteMes])
            ->assertCanNotSeeTableRecords([$antiguo]);
    }

    public function test_filtra_por_tipo_y_area(): void
    {
        $this->entrarCon(['View:InformeAltasBajas']);

        $finanzas = Area::factory()->create();
        $legal = Area::factory()->create();
        $deFinanzas = $this->personaActiva(['id_area' => $finanzas->id_area], today());
        $deLegal = $this->personaActiva(['id_area' => $legal->id_area], today());
        $bajaDeFinanzas = Movimiento::factory()->baja()->create(['usuario_id' => $deFinanzas->id, 'fecha' => today()]);

        Livewire::test(AltasBajasTabla::class)
            ->filterTable('tipo', 'Baja')
            ->assertCanSeeTableRecords([$bajaDeFinanzas])
            ->assertCanNotSeeTableRecords([$deFinanzas->movimientos()->where('tipo', 'Alta')->sole()]);

        Livewire::test(AltasBajasTabla::class)
            ->resetTableFilters()
            ->filterTable('area', [$legal->id_area])
            ->assertCanSeeTableRecords([$deLegal->movimientos()->sole()])
            ->assertCanNotSeeTableRecords([$bajaDeFinanzas]);
    }

    public function test_el_csv_tiene_las_columnas_del_informe(): void
    {
        $this->entrarCon(['View:InformeAltasBajas', 'Export:InformeAltasBajas']);

        $area = Area::factory()->create(['area' => 'Riesgos']);
        $this->personaActiva(['name' => 'Ana Alta', 'id_area' => $area->id_area], today()->startOfMonth());

        $csv = $this->descargarCsv(Livewire::test(AltasBajasTabla::class));

        $this->assertSame(['Fecha', 'Tipo', 'Persona', 'Área', 'Cargo', '¿Tiene PDF firmado?'], $csv['filas'][0]);
        $this->assertSame([today()->startOfMonth()->format('d/m/Y'), 'Alta', 'Ana Alta', 'Riesgos'], array_slice($csv['filas'][1], 0, 4));
        $this->assertSame('No', $csv['filas'][1][5]);
    }

    public function test_la_tabla_no_tiene_acciones_de_escritura(): void
    {
        $this->entrarCon(['View:InformeAltasBajas', 'Export:InformeAltasBajas']);

        $tabla = Livewire::test(AltasBajasTabla::class)->instance()->getTable();

        $this->assertSame([], $tabla->getRecordActions());
        $this->assertFalse($tabla->isSelectionEnabled());
    }
}

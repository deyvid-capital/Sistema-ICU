<?php

namespace Tests\Feature\Informes;

use App\Filament\Clusters\Informes\Pages\InformeAccesos;
use App\Filament\Clusters\Informes\Pages\PanelDeControl;
use App\Filament\Clusters\Informes\Tablas\Accesos\TablaDeAccesos;
use App\Filament\Clusters\Informes\Widgets\AccesosActivosPorAreaChart;
use App\Filament\Clusters\Informes\Widgets\AltasBajasPorMesChart;
use App\Filament\Clusters\Informes\Widgets\ResumenInformesStats;
use App\Filament\Pages\Dashboard;
use App\Models\AccesoDaza;
use App\Models\AccesoSistema;
use App\Models\Area;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Informes\Concerns\PreparaInformes;
use Tests\TestCase;

class PanelDeControlTest extends TestCase
{
    use PreparaInformes;
    use RefreshDatabase;

    /**
     * @return list<string>
     */
    private function permisosDeTodosLosWidgets(): array
    {
        return array_map(fn (string $widget): string => 'View:'.class_basename($widget), PanelDeControl::widgets());
    }

    public function test_la_pagina_muestra_la_cabecera_y_los_widgets_permitidos(): void
    {
        $this->entrarCon(['View:PanelDeControl', ...$this->permisosDeTodosLosWidgets()]);

        $this->get(PanelDeControl::getUrl(panel: 'admin'))
            ->assertOk()
            ->assertSee('Para qué sirve:')
            ->assertSeeLivewire(AltasBajasPorMesChart::class)
            ->assertSeeLivewire(AccesosActivosPorAreaChart::class)
            ->assertSeeLivewire(ResumenInformesStats::class);
    }

    public function test_sin_permiso_del_widget_no_aparece_y_sin_permiso_de_la_pagina_da_403(): void
    {
        $this->entrarCon(['View:PanelDeControl', 'View:AltasBajasPorMesChart']);

        $this->get(PanelDeControl::getUrl(panel: 'admin'))
            ->assertOk()
            ->assertSeeLivewire(AltasBajasPorMesChart::class)
            ->assertDontSeeLivewire(AccesosActivosPorAreaChart::class);

        $this->entrarCon([]);

        $this->get(PanelDeControl::getUrl(panel: 'admin'))->assertForbidden();
    }

    public function test_los_widgets_del_centro_de_informes_no_aparecen_en_el_dashboard(): void
    {
        $this->assertContains(AltasBajasPorMesChart::class, Filament::getPanel('admin')->getWidgets());

        foreach (app(Dashboard::class)->getWidgets() as $widget) {
            $this->assertStringStartsNotWith('App\\Filament\\Clusters\\Informes\\', $widget);
        }
    }

    public function test_el_atajo_ver_casos_sigue_abriendo_el_informe_filtrado(): void
    {
        AccesoDaza::factory()->create(['usuario_id' => $this->personaDeBaja()->id, 'estado' => true]);

        $this->entrarCon(['View:InformeAccesos']);

        $this->get(InformeAccesos::urlDeCasos(TablaDeAccesos::CASOS_BAJA_CON_ACCESO))
            ->assertOk()
            ->assertSee('Solo personas de baja con acceso activo');
    }

    public function test_accesos_por_area_suma_todos_los_tipos_activos(): void
    {
        $this->entrarCon(['View:AccesosActivosPorAreaChart']);

        $finanzas = Area::factory()->create();
        $persona = $this->personaActiva(['id_area' => $finanzas->id_area]);
        AccesoDaza::factory()->create(['usuario_id' => $persona->id, 'estado' => true]);
        AccesoSistema::factory()->create(['usuario_id' => $persona->id, 'estado' => true]);
        AccesoSistema::factory()->create(['usuario_id' => $persona->id, 'estado' => false]);

        $totales = Livewire::test(AccesosActivosPorAreaChart::class)->instance()->accesosPorArea();

        $this->assertSame([$finanzas->id_area => 2], $totales);
    }
}

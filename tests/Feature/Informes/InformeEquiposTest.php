<?php

namespace Tests\Feature\Informes;

use App\Enums\EstadoEquipo;
use App\Filament\Clusters\Informes\Pages\InformeEquipos;
use App\Filament\Clusters\Informes\Tablas\EquiposTabla;
use App\Models\AsignacionEquipo;
use App\Models\Equipo;
use App\Models\MantenimientoEquipo;
use App\Models\ModeloLaptop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Informes\Concerns\PreparaInformes;
use Tests\TestCase;

class InformeEquiposTest extends TestCase
{
    use PreparaInformes;
    use RefreshDatabase;

    public function test_la_pagina_abre_con_permiso_y_sin_el_responde_403(): void
    {
        $this->entrarCon(['View:InformeEquipos']);
        $this->get(InformeEquipos::getUrl(panel: 'admin'))->assertOk();

        $this->entrarCon([]);
        $this->get(InformeEquipos::getUrl(panel: 'admin'))->assertForbidden();
        Livewire::test(EquiposTabla::class)->assertForbidden();
    }

    public function test_ver_casos_de_garantia_vencida_muestra_solo_equipos_en_uso_vencidos(): void
    {
        $this->entrarCon(['View:InformeEquipos']);

        $caso = Equipo::factory()->create(['estado' => EstadoEquipo::Asignado, 'venc_garantia' => today()->subDay()]);
        $libreVencido = Equipo::factory()->create(['estado' => EstadoEquipo::SinAsignar, 'venc_garantia' => today()->subDay()]);
        $venceHoy = Equipo::factory()->create(['estado' => EstadoEquipo::Asignado, 'venc_garantia' => today()]);

        Livewire::test(EquiposTabla::class, ['casos' => EquiposTabla::CASOS_GARANTIA_VENCIDA])
            ->assertCanSeeTableRecords([$caso])
            ->assertCanNotSeeTableRecords([$libreVencido, $venceHoy]);

        $this->assertSame(1, EquiposTabla::contarCasos(EquiposTabla::CASOS_GARANTIA_VENCIDA));
    }

    public function test_ver_casos_de_asignados_a_baja_solo_cuenta_la_asignacion_vigente(): void
    {
        $this->entrarCon(['View:InformeEquipos']);

        $deBaja = $this->personaDeBaja();
        $caso = Equipo::factory()->create();
        AsignacionEquipo::factory()->create(['service_tag' => $caso->service_tag, 'usuario_id' => $deBaja->id, 'fecha_fin' => null]);
        $devuelto = Equipo::factory()->create();
        AsignacionEquipo::factory()->create(['service_tag' => $devuelto->service_tag, 'usuario_id' => $deBaja->id, 'fecha_fin' => today()->subMonth()]);
        $deActiva = Equipo::factory()->create();
        AsignacionEquipo::factory()->create(['service_tag' => $deActiva->service_tag, 'usuario_id' => $this->personaActiva()->id, 'fecha_fin' => null]);

        Livewire::test(EquiposTabla::class, ['casos' => EquiposTabla::CASOS_ASIGNADOS_A_BAJA])
            ->assertCanSeeTableRecords([$caso])
            ->assertCanNotSeeTableRecords([$devuelto, $deActiva]);

        $this->assertSame(1, EquiposTabla::contarCasos(EquiposTabla::CASOS_ASIGNADOS_A_BAJA));
    }

    public function test_filtra_por_asignado_o_libre_y_por_mantenimiento_antiguo(): void
    {
        $this->entrarCon(['View:InformeEquipos']);

        $asignado = Equipo::factory()->create();
        AsignacionEquipo::factory()->create(['service_tag' => $asignado->service_tag, 'usuario_id' => $this->personaActiva()->id, 'fecha_fin' => null]);
        MantenimientoEquipo::factory()->create(['service_tag' => $asignado->service_tag, 'fecha_soporte' => today()->subMonth()]);
        $libre = Equipo::factory()->create();
        MantenimientoEquipo::factory()->create(['service_tag' => $libre->service_tag, 'fecha_soporte' => today()->subYears(2)]);

        Livewire::test(EquiposTabla::class)
            ->filterTable('asignacion', 'libre')
            ->assertCanSeeTableRecords([$libre])
            ->assertCanNotSeeTableRecords([$asignado]);

        Livewire::test(EquiposTabla::class)
            ->resetTableFilters()
            ->filterTable('mantenimiento', '12')
            ->assertCanSeeTableRecords([$libre])
            ->assertCanNotSeeTableRecords([$asignado]);
    }

    public function test_el_csv_tiene_las_columnas_del_informe(): void
    {
        $this->entrarCon(['View:InformeEquipos', 'Export:InformeEquipos']);

        $equipo = Equipo::factory()->create([
            'service_tag' => 'ABC1234',
            'nombre_equipo' => 'LAPTOP-001',
            'modelo_id' => ModeloLaptop::factory()->create(['nombre' => 'Latitude 5440'])->id,
            'estado' => EstadoEquipo::Asignado,
            'venc_garantia' => '2027-01-31',
        ]);
        AsignacionEquipo::factory()->create(['service_tag' => $equipo->service_tag, 'usuario_id' => $this->personaActiva(['name' => 'Eli Equipo'])->id, 'fecha_fin' => null]);
        MantenimientoEquipo::factory()->create(['service_tag' => $equipo->service_tag, 'fecha_soporte' => '2026-06-01']);

        $csv = $this->descargarCsv(Livewire::test(EquiposTabla::class));

        $this->assertSame(
            ['Service tag', 'Nombre del equipo', 'Modelo', 'Estado', 'Asignado a', 'Área', 'Estado de la persona', 'Fin de garantía', 'Último mantenimiento'],
            $csv['filas'][0],
        );
        $this->assertSame(['ABC1234', 'LAPTOP-001', 'Latitude 5440', 'Asignado', 'Eli Equipo'], array_slice($csv['filas'][1], 0, 5));
        $this->assertSame(['Activo', '31/01/2027', '01/06/2026'], array_slice($csv['filas'][1], 6));
    }

    public function test_la_tabla_no_tiene_acciones_de_escritura(): void
    {
        $this->entrarCon(['View:InformeEquipos', 'Export:InformeEquipos']);

        $tabla = Livewire::test(EquiposTabla::class)->instance()->getTable();

        $this->assertSame([], $tabla->getRecordActions());
        $this->assertFalse($tabla->isSelectionEnabled());
    }
}

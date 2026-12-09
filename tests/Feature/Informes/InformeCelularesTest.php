<?php

namespace Tests\Feature\Informes;

use App\Filament\Clusters\Informes\Pages\InformeCelulares;
use App\Filament\Clusters\Informes\Tablas\CelularesTabla;
use App\Models\AsigCelular;
use App\Models\Celular;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Informes\Concerns\PreparaInformes;
use Tests\TestCase;

class InformeCelularesTest extends TestCase
{
    use PreparaInformes;
    use RefreshDatabase;

    public function test_la_pagina_abre_con_permiso_y_sin_el_responde_403(): void
    {
        $this->entrarCon(['View:InformeCelulares']);
        $this->get(InformeCelulares::getUrl(panel: 'admin'))->assertOk();

        $this->entrarCon([]);
        $this->get(InformeCelulares::getUrl(panel: 'admin'))->assertForbidden();
        Livewire::test(CelularesTabla::class)->assertForbidden();
    }

    public function test_ver_casos_muestra_celulares_asignados_a_personas_de_baja(): void
    {
        $this->entrarCon(['View:InformeCelulares']);

        $deBaja = $this->personaDeBaja();
        $caso = AsigCelular::factory()->create(['usuario_id' => $deBaja->id])->celular;
        $devuelto = AsigCelular::factory()->create(['usuario_id' => $deBaja->id, 'fecha_fin' => today()])->celular;
        $deActiva = AsigCelular::factory()->create(['usuario_id' => $this->personaActiva()->id])->celular;

        Livewire::test(CelularesTabla::class, ['casos' => CelularesTabla::CASOS_ASIGNADOS_A_BAJA])
            ->assertCanSeeTableRecords([$caso])
            ->assertCanNotSeeTableRecords([$devuelto, $deActiva]);

        $this->assertSame(1, CelularesTabla::contarCasos(CelularesTabla::CASOS_ASIGNADOS_A_BAJA));
    }

    public function test_filtra_asignados_y_libres(): void
    {
        $this->entrarCon(['View:InformeCelulares']);

        $asignado = AsigCelular::factory()->create(['usuario_id' => $this->personaActiva()->id])->celular;
        $libre = Celular::factory()->create();

        Livewire::test(CelularesTabla::class)
            ->filterTable('asignacion', 'libre')
            ->assertCanSeeTableRecords([$libre])
            ->assertCanNotSeeTableRecords([$asignado]);
    }

    public function test_el_csv_protege_el_imei_y_deduce_el_estado(): void
    {
        $this->entrarCon(['View:InformeCelulares', 'Export:InformeCelulares']);

        $celular = Celular::factory()->create(['marca' => 'Samsung', 'modelo' => 'A54', 'imei' => '=1+2']);
        AsigCelular::factory()->create([
            'celular_id' => $celular->id,
            'usuario_id' => $this->personaActiva(['name' => 'Ceci Celular'])->id,
            'fecha_inicio' => '2026-04-02',
        ]);

        $csv = $this->descargarCsv(Livewire::test(CelularesTabla::class));

        $this->assertSame(
            ['Marca', 'Modelo', 'IMEI', 'Estado', 'Asignado a', 'Área', 'Estado de la persona', 'Fecha de entrega'],
            $csv['filas'][0],
        );
        $this->assertSame(['Samsung', 'A54', "'=1+2", 'Asignado', 'Ceci Celular'], array_slice($csv['filas'][1], 0, 5));
        $this->assertSame('02/04/2026', $csv['filas'][1][7]);
    }

    public function test_la_tabla_no_tiene_acciones_de_escritura(): void
    {
        $this->entrarCon(['View:InformeCelulares', 'Export:InformeCelulares']);

        $tabla = Livewire::test(CelularesTabla::class)->instance()->getTable();

        $this->assertSame([], $tabla->getRecordActions());
        $this->assertFalse($tabla->isSelectionEnabled());
    }
}

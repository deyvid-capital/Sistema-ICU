<?php

namespace Tests\Feature\Informes;

use App\Enums\DominioActividad;
use App\Filament\Clusters\Informes\Pages\InformePersonal;
use App\Filament\Clusters\Informes\Tablas\PersonalTabla;
use App\Models\Area;
use App\Models\Cargo;
use App\Models\Movimiento;
use App\Models\User;
use App\Support\Auditoria\AuditorInformes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Informes\Concerns\PreparaInformes;
use Tests\TestCase;

class InformePersonalTest extends TestCase
{
    use PreparaInformes;
    use RefreshDatabase;

    public function test_la_pagina_abre_con_permiso_de_ver(): void
    {
        $this->entrarCon(['View:InformePersonal']);

        $this->get(InformePersonal::getUrl(panel: 'admin'))
            ->assertOk()
            ->assertSee('Para qué sirve:')
            ->assertSee('Qué hacer:');
    }

    public function test_sin_permiso_de_ver_la_pagina_y_la_tabla_responden_403(): void
    {
        $this->entrarCon([]);

        $this->get(InformePersonal::getUrl(panel: 'admin'))->assertForbidden();

        Livewire::test(PersonalTabla::class)->assertForbidden();
    }

    public function test_con_el_filtro_por_defecto_da_la_misma_lista_que_lista_usuarios(): void
    {
        $this->entrarCon(['View:InformePersonal']);

        $activo = $this->personaActiva(['name' => 'Juan Activo']);
        $deBaja = $this->personaDeBaja(['name' => 'Pedro Baja']);
        $sinMovimiento = User::factory()->create(['name' => 'Sin Movimiento']);
        $reingreso = $this->personaDeBaja(['name' => 'Rosa Reingreso']);
        Movimiento::factory()->alta()->create(['usuario_id' => $reingreso->id, 'fecha' => now()]);

        Livewire::test(PersonalTabla::class)
            ->assertCanSeeTableRecords([$activo, $reingreso])
            ->assertCanNotSeeTableRecords([$deBaja, $sinMovimiento]);
    }

    public function test_ordena_por_apellidos_y_nombres_como_lista_usuarios(): void
    {
        $this->entrarCon(['View:InformePersonal']);

        $zeta = $this->personaActiva(['nombres' => 'Ana', 'apellidos' => 'Zeta']);
        $alfa = $this->personaActiva(['nombres' => 'Luis', 'apellidos' => 'Alfa']);

        Livewire::test(PersonalTabla::class)->assertCanSeeTableRecords([$alfa, $zeta], inOrder: true);
    }

    public function test_el_boton_descargar_solo_aparece_con_el_permiso_export(): void
    {
        $this->entrarCon(['View:InformePersonal']);

        Livewire::test(PersonalTabla::class)->assertActionHidden($this->accionDescargarCsv());

        $this->entrarCon(['View:InformePersonal', 'Export:InformePersonal']);

        Livewire::test(PersonalTabla::class)->assertActionVisible($this->accionDescargarCsv());
    }

    public function test_el_csv_lleva_bom_punto_y_coma_y_las_columnas_del_informe(): void
    {
        $this->entrarCon(['View:InformePersonal', 'Export:InformePersonal']);

        $area = Area::factory()->create(['area' => 'Tecnología']);
        $cargo = Cargo::factory()->create(['area_id' => $area->id_area, 'cargo' => 'Analista']);

        $this->personaActiva([
            'name' => 'Juan Pérez',
            'carnet' => '1234567',
            'email' => 'juan@capitalsafi.com',
            'telefono' => '+591 70000001',
            'id_area' => $area->id_area,
            'id_cargo' => $cargo->id_cargo,
        ], now()->setDate(2026, 3, 15));

        $csv = $this->descargarCsv(Livewire::test(PersonalTabla::class));

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv['contenido']);
        $this->assertMatchesRegularExpression('/^informe-personal-\d{4}-\d{2}-\d{2}-\d{4}\.csv$/', $csv['nombre']);
        $this->assertSame(
            ['Nombre completo', 'Carnet', 'Correo', 'Celular', 'Área', 'Cargo', 'Estado', 'Fecha de alta', 'Fecha de baja'],
            $csv['filas'][0],
        );
        $this->assertSame(
            ['Juan Pérez', '1234567', 'juan@capitalsafi.com', "'+591 70000001", 'Tecnología', 'Analista', 'Activo', '15/03/2026', ''],
            $csv['filas'][1],
        );
    }

    public function test_el_csv_respeta_los_filtros_de_la_pantalla(): void
    {
        $this->entrarCon(['View:InformePersonal', 'Export:InformePersonal']);

        $finanzas = Area::factory()->create(['area' => 'Finanzas']);
        $legal = Area::factory()->create(['area' => 'Legal']);

        $this->personaActiva(['name' => 'De Finanzas', 'id_area' => $finanzas->id_area]);
        $this->personaActiva(['name' => 'De Legal', 'id_area' => $legal->id_area]);
        $this->personaDeBaja(['name' => 'Finanzas de baja', 'id_area' => $finanzas->id_area]);

        $csv = $this->descargarCsv(Livewire::test(PersonalTabla::class)
            ->filterTable('area', [$finanzas->id_area]));

        $this->assertSame(['De Finanzas'], array_column(array_slice($csv['filas'], 1), 0));
    }

    public function test_sin_datos_no_descarga_y_avisa(): void
    {
        $this->entrarCon(['View:InformePersonal', 'Export:InformePersonal']);

        $componente = Livewire::test(PersonalTabla::class)
            ->callAction($this->accionDescargarCsv())
            ->assertNotified('No hay datos con estos filtros');

        $this->assertArrayNotHasKey('download', $componente->effects);
        $this->assertSame(0, Activity::query()->where('log_name', DominioActividad::Informes->value)->count());
    }

    public function test_la_descarga_queda_en_el_registro_de_actividad(): void
    {
        $usuario = $this->entrarCon(['View:InformePersonal', 'Export:InformePersonal']);

        $area = Area::factory()->create(['area' => 'Finanzas']);
        $this->personaActiva(['id_area' => $area->id_area]);
        $this->personaActiva(['id_area' => $area->id_area]);

        $this->descargarCsv(Livewire::test(PersonalTabla::class)->filterTable('area', [$area->id_area]));

        $registro = Activity::query()->where('log_name', DominioActividad::Informes->value)->sole();

        $this->assertSame(AuditorInformes::EVENTO_DESCARGA, $registro->event);
        $this->assertTrue($registro->causer->is($usuario));
        $this->assertSame('Personal', $registro->properties['informe']);
        $this->assertSame('CSV', $registro->properties['formato']);
        $this->assertSame(2, $registro->properties['filas']);
        $this->assertStringContainsString('Finanzas', $registro->properties['filtros']);
        $this->assertStringContainsString('Activo', $registro->properties['filtros']);
    }

    public function test_la_tabla_no_tiene_acciones_de_escritura(): void
    {
        $this->entrarCon(['View:InformePersonal', 'Export:InformePersonal']);

        $tabla = Livewire::test(PersonalTabla::class)->instance()->getTable();

        $this->assertSame([], $tabla->getRecordActions());
        $this->assertSame([], $tabla->getToolbarActions());
        $this->assertFalse($tabla->isSelectionEnabled());
    }
}

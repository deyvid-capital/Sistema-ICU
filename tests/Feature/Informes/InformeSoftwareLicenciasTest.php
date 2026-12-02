<?php

namespace Tests\Feature\Informes;

use App\Enums\OrigenLicencia;
use App\Filament\Clusters\Informes\Pages\InformeSoftwareLicencias;
use App\Filament\Clusters\Informes\Tablas\ExcepcionesSoftwareTabla;
use App\Filament\Clusters\Informes\Tablas\LicenciasTabla;
use App\Filament\Clusters\Informes\Tablas\SoftwarePorPersonaTabla;
use App\Models\Licencia;
use App\Models\LicenciaUsuario;
use App\Models\Software;
use App\Models\SoftwareExc;
use App\Models\SoftwareUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Informes\Concerns\PreparaInformes;
use Tests\TestCase;

class InformeSoftwareLicenciasTest extends TestCase
{
    use PreparaInformes;
    use RefreshDatabase;

    public function test_las_pestanas_abren_con_permiso_y_sin_el_responden_403(): void
    {
        $this->entrarCon(['View:InformeSoftwareLicencias']);

        foreach (array_keys(InformeSoftwareLicencias::tablas()) as $pestana) {
            $this->get(InformeSoftwareLicencias::getUrl(['pestana' => $pestana], panel: 'admin'))->assertOk();
        }

        $this->entrarCon([]);

        $this->get(InformeSoftwareLicencias::getUrl(panel: 'admin'))->assertForbidden();
        Livewire::test(LicenciasTabla::class)->assertForbidden();
    }

    public function test_software_por_persona_filtra_por_software(): void
    {
        $this->entrarCon(['View:InformeSoftwareLicencias']);

        $office = Software::factory()->create(['nombre_software' => 'Office']);
        $persona = $this->personaActiva();
        $conOffice = SoftwareUsuario::factory()->create(['usuario_id' => $persona->id, 'id_software' => $office->id_software]);
        $otro = SoftwareUsuario::factory()->create(['usuario_id' => $persona->id, 'id_software' => Software::factory()->create()->id_software]);

        Livewire::test(SoftwarePorPersonaTabla::class)
            ->filterTable('software', [$office->id_software])
            ->assertCanSeeTableRecords([$conOffice])
            ->assertCanNotSeeTableRecords([$otro]);
    }

    public function test_ver_casos_de_excepciones_muestra_solo_las_pendientes(): void
    {
        $this->entrarCon(['View:InformeSoftwareLicencias']);

        $pendiente = SoftwareExc::factory()->create();
        $aprobada = SoftwareExc::factory()->aprobada()->create();
        $rechazada = SoftwareExc::factory()->rechazada()->create();

        Livewire::test(ExcepcionesSoftwareTabla::class, ['casos' => ExcepcionesSoftwareTabla::CASOS_PENDIENTES])
            ->assertCanSeeTableRecords([$pendiente])
            ->assertCanNotSeeTableRecords([$aprobada, $rechazada]);

        $this->assertSame(1, ExcepcionesSoftwareTabla::contarCasos(ExcepcionesSoftwareTabla::CASOS_PENDIENTES));
    }

    public function test_ver_casos_de_licencias_muestra_las_asignadas_a_personas_de_baja(): void
    {
        $this->entrarCon(['View:InformeSoftwareLicencias']);

        $licencia = Licencia::factory()->create();
        $deBaja = $this->personaDeBaja();
        $caso = LicenciaUsuario::factory()->create(['usuario_id' => $deBaja->id, 'licencia_id' => $licencia->id, 'estado' => true]);
        $retirada = LicenciaUsuario::factory()->create(['usuario_id' => $deBaja->id, 'licencia_id' => Licencia::factory()->create()->id, 'estado' => false]);
        $deActiva = LicenciaUsuario::factory()->create(['usuario_id' => $this->personaActiva()->id, 'licencia_id' => $licencia->id, 'estado' => true]);

        Livewire::test(LicenciasTabla::class, ['casos' => LicenciasTabla::CASOS_BAJA])
            ->assertCanSeeTableRecords([$caso])
            ->assertCanNotSeeTableRecords([$retirada, $deActiva]);

        $this->assertSame(1, LicenciasTabla::contarCasos(LicenciasTabla::CASOS_BAJA));
    }

    public function test_el_csv_de_licencias_indica_el_origen(): void
    {
        $this->entrarCon(['View:InformeSoftwareLicencias', 'Export:InformeSoftwareLicencias']);

        $licencia = Licencia::factory()->create(['nombre_licencia' => 'Microsoft 365 E3']);
        LicenciaUsuario::factory()->create([
            'usuario_id' => $this->personaActiva(['name' => 'Lia Licencia'])->id,
            'licencia_id' => $licencia->id,
            'estado' => true,
            'origen' => OrigenLicencia::Graph,
            'fecha' => '2026-05-10',
        ]);

        $csv = $this->descargarCsv(Livewire::test(LicenciasTabla::class));

        $this->assertSame(['Licencia', 'Persona', 'Área', 'Estado de la persona', 'Asignada', 'Fecha de asignación', 'Origen'], $csv['filas'][0]);
        $this->assertSame('Microsoft 365 E3', $csv['filas'][1][0]);
        $this->assertSame('Lia Licencia', $csv['filas'][1][1]);
        $this->assertSame(['Activo', 'Sí', '10/05/2026', 'Microsoft'], array_slice($csv['filas'][1], 3));
    }

    public function test_el_csv_de_excepciones_tiene_las_columnas_del_informe(): void
    {
        $this->entrarCon(['View:InformeSoftwareLicencias', 'Export:InformeSoftwareLicencias']);

        SoftwareExc::factory()->create(['usuario_id' => $this->personaActiva()->id]);

        $csv = $this->descargarCsv(Livewire::test(ExcepcionesSoftwareTabla::class));

        $this->assertSame(
            ['Persona', 'Área', 'Estado de la persona', 'Software', 'Tipo', 'Desde', 'Hasta', 'Estado', 'Decidida por'],
            $csv['filas'][0],
        );
        $this->assertSame('Pendiente', $csv['filas'][1][7]);
    }

    public function test_las_pestanas_no_tienen_acciones_de_escritura(): void
    {
        $this->entrarCon(['View:InformeSoftwareLicencias', 'Export:InformeSoftwareLicencias']);

        foreach (InformeSoftwareLicencias::tablas() as $clase) {
            $tabla = Livewire::test($clase)->instance()->getTable();

            $this->assertSame([], $tabla->getRecordActions(), $clase);
            $this->assertFalse($tabla->isSelectionEnabled(), $clase);
        }
    }
}

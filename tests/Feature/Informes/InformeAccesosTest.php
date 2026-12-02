<?php

namespace Tests\Feature\Informes;

use App\Filament\Clusters\Informes\Pages\InformeAccesos;
use App\Filament\Clusters\Informes\Tablas\Accesos\AccesosDazaTabla;
use App\Filament\Clusters\Informes\Tablas\Accesos\AccesosVpnTabla;
use App\Filament\Clusters\Informes\Tablas\Accesos\TablaDeAccesos;
use App\Models\AccesoDaza;
use App\Models\UsuarioFortitoken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Informes\Concerns\PreparaInformes;
use Tests\TestCase;

class InformeAccesosTest extends TestCase
{
    use PreparaInformes;
    use RefreshDatabase;

    public function test_cada_pestana_abre_con_el_permiso_de_la_pagina(): void
    {
        $this->entrarCon(['View:InformeAccesos']);

        foreach (array_keys(InformeAccesos::tablas()) as $pestana) {
            $this->get(InformeAccesos::getUrl(['pestana' => $pestana], panel: 'admin'))->assertOk();
        }

        foreach (InformeAccesos::tablas() as $tabla) {
            Livewire::test($tabla)->assertOk();
        }
    }

    public function test_sin_permiso_las_pestanas_responden_403(): void
    {
        $this->entrarCon([]);

        $this->get(InformeAccesos::getUrl(panel: 'admin'))->assertForbidden();
        Livewire::test(AccesosDazaTabla::class)->assertForbidden();
    }

    public function test_el_atajo_muestra_solo_personas_de_baja_con_el_acceso_activo(): void
    {
        $this->entrarCon(['View:InformeAccesos']);

        $deBaja = $this->personaDeBaja();
        $activa = $this->personaActiva();
        $reingreso = $this->personaDeBaja();
        $reingreso->movimientos()->create(['tipo' => 'Alta', 'fecha' => today(), 'cargo_id' => $reingreso->id_cargo]);

        $caso = AccesoDaza::factory()->create(['usuario_id' => $deBaja->id, 'estado' => true]);
        $inactivoDeBaja = AccesoDaza::factory()->create(['usuario_id' => $deBaja->id, 'estado' => false]);
        $deActiva = AccesoDaza::factory()->create(['usuario_id' => $activa->id, 'estado' => true]);
        $deReingreso = AccesoDaza::factory()->create(['usuario_id' => $reingreso->id, 'estado' => true]);
        $eliminado = AccesoDaza::factory()->create(['usuario_id' => $deBaja->id, 'estado' => true]);
        $eliminado->delete();

        Livewire::test(AccesosDazaTabla::class, ['casos' => TablaDeAccesos::CASOS_BAJA_CON_ACCESO])
            ->assertCanSeeTableRecords([$caso])
            ->assertCanNotSeeTableRecords([$inactivoDeBaja, $deActiva, $deReingreso]);

        $this->assertSame(1, AccesosDazaTabla::contarCasos(TablaDeAccesos::CASOS_BAJA_CON_ACCESO));
        $this->assertSame(0, AccesosVpnTabla::contarCasos(TablaDeAccesos::CASOS_BAJA_CON_ACCESO));
    }

    public function test_ver_casos_abre_la_primera_pestana_que_tiene_casos(): void
    {
        $this->entrarCon(['View:InformeAccesos']);

        UsuarioFortitoken::factory()->create(['usuario_id' => $this->personaDeBaja()->id, 'estado' => true]);

        $this->get(InformeAccesos::urlDeCasos(TablaDeAccesos::CASOS_BAJA_CON_ACCESO))
            ->assertOk()
            ->assertSeeLivewire(AccesosVpnTabla::class);
    }

    public function test_filtra_por_estado_del_acceso(): void
    {
        $this->entrarCon(['View:InformeAccesos']);

        $activo = AccesoDaza::factory()->create(['usuario_id' => $this->personaActiva()->id, 'estado' => true]);
        $inactivo = AccesoDaza::factory()->create(['usuario_id' => $this->personaActiva()->id, 'estado' => false]);

        Livewire::test(AccesosDazaTabla::class)
            ->filterTable('estado', false)
            ->assertCanSeeTableRecords([$inactivo])
            ->assertCanNotSeeTableRecords([$activo]);
    }

    public function test_el_csv_de_vpn_no_incluye_el_serial_del_token(): void
    {
        $this->entrarCon(['View:InformeAccesos', 'Export:InformeAccesos']);

        UsuarioFortitoken::factory()->create([
            'usuario_id' => $this->personaActiva(['name' => 'Eva Token'])->id,
            'nombre_token' => 'Token Eva',
            'serial' => 'FTK-SECRETO-123',
            'estado' => true,
        ]);

        $csv = $this->descargarCsv(Livewire::test(AccesosVpnTabla::class));

        $this->assertSame(
            ['Persona', 'Área', 'Cargo', 'Estado de la persona', 'Token', 'Estado del acceso', 'Registrado el'],
            $csv['filas'][0],
        );
        $this->assertSame('Eva Token', $csv['filas'][1][0]);
        $this->assertSame('Token Eva', $csv['filas'][1][4]);
        $this->assertSame('Activo', $csv['filas'][1][5]);
        $this->assertStringNotContainsString('FTK-SECRETO-123', $csv['contenido']);
    }

    public function test_la_descarga_se_audita_con_el_nombre_de_la_pestana(): void
    {
        $this->entrarCon(['View:InformeAccesos', 'Export:InformeAccesos']);

        AccesoDaza::factory()->create(['usuario_id' => $this->personaActiva()->id]);

        $csv = $this->descargarCsv(Livewire::test(AccesosDazaTabla::class));

        $this->assertMatchesRegularExpression('/^informe-accesos-daza-/', $csv['nombre']);
        $this->assertDatabaseHas('activity_log', ['log_name' => 'informes', 'description' => 'Descargó el informe «Accesos · DAZA» (CSV)']);
    }

    public function test_las_pestanas_no_tienen_acciones_de_escritura(): void
    {
        $this->entrarCon(['View:InformeAccesos', 'Export:InformeAccesos']);

        foreach (InformeAccesos::tablas() as $clase) {
            $tabla = Livewire::test($clase)->instance()->getTable();

            $this->assertSame([], $tabla->getRecordActions(), $clase);
            $this->assertFalse($tabla->isSelectionEnabled(), $clase);
        }
    }
}

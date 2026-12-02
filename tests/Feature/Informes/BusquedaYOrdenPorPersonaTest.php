<?php

namespace Tests\Feature\Informes;

use App\Filament\Clusters\Informes\Tablas\Accesos\AccesosVpnTabla;
use App\Filament\Clusters\Informes\Tablas\CelularesTabla;
use App\Filament\Clusters\Informes\Tablas\EquiposTabla;
use App\Models\AsigCelular;
use App\Models\AsignacionEquipo;
use App\Models\Equipo;
use App\Models\UsuarioFortitoken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Informes\Concerns\PreparaInformes;
use Tests\TestCase;

/**
 * La columna «Persona» / «Asignado a» llega por relación (en equipos y
 * celulares, a través de la asignación vigente): buscar y ordenar por ella no
 * debe romper la consulta.
 */
class BusquedaYOrdenPorPersonaTest extends TestCase
{
    use PreparaInformes;
    use RefreshDatabase;

    public function test_equipos_busca_y_ordena_por_la_persona_asignada(): void
    {
        $this->entrarCon(['View:InformeEquipos']);

        $deAna = $this->equipoAsignadoA('Ana Zapata');
        $deBruno = $this->equipoAsignadoA('Bruno Arce');

        Livewire::test(EquiposTabla::class)
            ->searchTable('Zapata')
            ->assertCanSeeTableRecords([$deAna])
            ->assertCanNotSeeTableRecords([$deBruno])
            ->searchTable(null)
            ->sortTable('asignacionActiva.usuario.name')
            ->assertCanSeeTableRecords([$deAna, $deBruno], inOrder: true)
            ->sortTable('asignacionActiva.usuario.name', 'desc')
            ->assertCanSeeTableRecords([$deBruno, $deAna], inOrder: true);
    }

    public function test_celulares_busca_y_ordena_por_la_persona_asignada(): void
    {
        $this->entrarCon(['View:InformeCelulares']);

        $deAna = AsigCelular::factory()->create(['usuario_id' => $this->personaActiva(['name' => 'Ana Zapata'])->id])->celular;
        $deBruno = AsigCelular::factory()->create(['usuario_id' => $this->personaActiva(['name' => 'Bruno Arce'])->id])->celular;

        Livewire::test(CelularesTabla::class)
            ->searchTable('Zapata')
            ->assertCanSeeTableRecords([$deAna])
            ->assertCanNotSeeTableRecords([$deBruno])
            ->searchTable(null)
            ->sortTable('asignacionActiva.usuario.name')
            ->assertCanSeeTableRecords([$deAna, $deBruno], inOrder: true)
            ->sortTable('asignacionActiva.usuario.name', 'desc')
            ->assertCanSeeTableRecords([$deBruno, $deAna], inOrder: true);
    }

    public function test_accesos_busca_y_ordena_por_la_persona(): void
    {
        $this->entrarCon(['View:InformeAccesos']);

        $deAna = UsuarioFortitoken::factory()->create(['usuario_id' => $this->personaActiva(['name' => 'Ana Zapata'])->id]);
        $deBruno = UsuarioFortitoken::factory()->create(['usuario_id' => $this->personaActiva(['name' => 'Bruno Arce'])->id]);

        Livewire::test(AccesosVpnTabla::class)
            ->searchTable('Zapata')
            ->assertCanSeeTableRecords([$deAna])
            ->assertCanNotSeeTableRecords([$deBruno])
            ->searchTable(null)
            ->sortTable('usuario.name')
            ->assertCanSeeTableRecords([$deAna, $deBruno], inOrder: true)
            ->sortTable('usuario.name', 'desc')
            ->assertCanSeeTableRecords([$deBruno, $deAna], inOrder: true);
    }

    private function equipoAsignadoA(string $nombre): Equipo
    {
        $equipo = Equipo::factory()->create();

        AsignacionEquipo::factory()->create([
            'service_tag' => $equipo->service_tag,
            'usuario_id' => $this->personaActiva(['name' => $nombre])->id,
            'fecha_fin' => null,
        ]);

        return $equipo;
    }
}

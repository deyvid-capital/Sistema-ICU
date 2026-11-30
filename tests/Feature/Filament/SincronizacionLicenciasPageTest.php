<?php

namespace Tests\Feature\Filament;

use App\Enums\EstadoSincronizacionGraph;
use App\Enums\GravedadIncidenciaGraph;
use App\Enums\TipoIncidenciaGraph;
use App\Enums\TipoSincronizacionGraph;
use App\Filament\Clusters\Configuracion\Pages\SincronizacionLicencias;
use App\Filament\Resources\Licencias\Pages\EditLicencia;
use App\Filament\Resources\Licencias\Pages\ListLicencias;
use App\Filament\Widgets\SincronizacionLicencias\HistorialTab;
use App\Filament\Widgets\SincronizacionLicencias\IncidenciasTab;
use App\Filament\Widgets\SincronizacionLicencias\LicenciasNuevasTab;
use App\Filament\Widgets\SincronizacionLicencias\SinFichaTab;
use App\Jobs\SincronizarLicenciasMicrosoftJob;
use App\Models\GraphSetting;
use App\Models\GraphSyncRun;
use App\Models\Licencia;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Feature\MicrosoftGraph\FalsificaMicrosoftGraph;
use Tests\TestCase;

class SincronizacionLicenciasPageTest extends TestCase
{
    use FalsificaMicrosoftGraph;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Gate::before(fn () => true);

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']));
        $this->actingAs($this->admin);
    }

    private function corridaConIncidencias(): GraphSyncRun
    {
        $corrida = GraphSyncRun::factory()->create([
            'estado' => EstadoSincronizacionGraph::Parcial,
            'usuarios_completos' => false,
            'contadores' => ['licencias_creadas' => 3, 'usuarios_sin_ficha' => 1],
        ]);

        $corrida->incidencias()->create([
            'gravedad' => GravedadIncidenciaGraph::Error,
            'tipo' => TipoIncidenciaGraph::Http,
            'identificador' => 'Página 2',
            'mensaje' => 'Microsoft Graph respondió HTTP 502.',
            'corrida_continuo' => false,
        ]);
        $corrida->incidencias()->create([
            'gravedad' => GravedadIncidenciaGraph::Aviso,
            'tipo' => TipoIncidenciaGraph::UsuarioSinFicha,
            'identificador' => 'nuevo@capitalsafi.com',
            'mensaje' => 'No hay ficha en ICU.',
            'detalle' => ['nombre' => 'Persona Nueva', 'correo' => 'nuevo@capitalsafi.com', 'licencias' => ['Office 365 E3']],
        ]);

        return $corrida;
    }

    public function test_la_pagina_muestra_el_resumen_de_la_ultima_corrida(): void
    {
        $this->configurarConexion();
        $corrida = $this->corridaConIncidencias();

        $this->get(SincronizacionLicencias::getUrl(panel: 'admin'))
            ->assertSuccessful()
            ->assertSee('Sincronización de licencias')
            ->assertSee("Corrida #{$corrida->id}")
            ->assertSee('Parcial')
            ->assertSee('no se leyeron todos los usuarios')
            ->assertSee('Microsoft Graph respondió HTTP 502.');
    }

    public function test_un_usuario_sin_permiso_no_abre_la_pagina(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs(User::factory()->create())
            ->get(SincronizacionLicencias::getUrl(panel: 'admin'))
            ->assertForbidden();
    }

    public function test_sincronizar_todo_encola_el_trabajo_sin_esperar_a_microsoft(): void
    {
        $this->configurarConexion();

        Livewire::test(SincronizacionLicencias::class)
            ->callAction('sincronizarTodo')
            ->assertNotified('Sincronización en curso');

        $corrida = GraphSyncRun::query()->sole();
        $this->assertSame(EstadoSincronizacionGraph::EnCurso, $corrida->estado);
        $this->assertSame(TipoSincronizacionGraph::Completa, $corrida->tipo);
        $this->assertSame($this->admin->id, $corrida->disparada_por_id);
        Queue::assertPushed(SincronizarLicenciasMicrosoftJob::class, fn ($job): bool => $job->corrida->is($corrida));
    }

    public function test_los_botones_se_desactivan_con_una_corrida_en_curso(): void
    {
        $this->configurarConexion();
        GraphSyncRun::factory()->enCurso()->create();

        Livewire::test(SincronizacionLicencias::class)
            ->assertActionDisabled('sincronizarTodo')
            ->assertActionDisabled('sincronizarCatalogo')
            ->assertActionDisabled('sincronizarAsignaciones')
            ->assertSee('Sincronización en curso');

        Queue::assertNothingPushed();
    }

    public function test_los_botones_se_desactivan_con_la_integracion_inactiva(): void
    {
        GraphSetting::query()->create(['activo' => false]);

        Livewire::test(SincronizacionLicencias::class)
            ->assertActionDisabled('sincronizarTodo')
            ->assertSee('La integración está desactivada');
    }

    public function test_las_pestanas_muestran_incidencias_sin_ficha_y_licencias_nuevas(): void
    {
        $corrida = $this->corridaConIncidencias();
        $nueva = Licencia::factory()->deMicrosoft(partNumber: 'SKU_RARO')->create(['nombre_licencia' => 'SKU_RARO']);
        $nombrada = Licencia::factory()->deMicrosoft(partNumber: 'ENTERPRISEPACK')->create(['nombre_licencia' => 'Office 365 E3']);

        Livewire::test(IncidenciasTab::class, ['corridaId' => $corrida->id])
            ->assertCanSeeTableRecords($corrida->incidencias()->where('tipo', 'http')->get())
            ->assertCanNotSeeTableRecords($corrida->incidencias()->where('tipo', 'usuario_sin_ficha')->get());

        Livewire::test(SinFichaTab::class, ['corridaId' => $corrida->id])
            ->assertSee('Persona Nueva')
            ->assertSee('nuevo@capitalsafi.com');

        Livewire::test(LicenciasNuevasTab::class)
            ->assertCanSeeTableRecords([$nueva])
            ->assertCanNotSeeTableRecords([$nombrada])
            ->callAction(TestAction::make('nombrar')->table($nueva), ['nombre_licencia' => 'Licencia rara'])
            ->assertHasNoFormErrors();

        $this->assertSame('Licencia rara', $nueva->refresh()->nombre_licencia);
        $this->assertTrue($nueva->nombre_editado);
    }

    public function test_el_historial_permite_ver_una_corrida_anterior(): void
    {
        $anterior = GraphSyncRun::factory()->fallida()->create();
        GraphSyncRun::factory()->create();

        Livewire::test(HistorialTab::class)
            ->callAction(TestAction::make('verResumen')->table($anterior))
            ->assertDispatched('corrida-seleccionada', id: $anterior->id);

        Livewire::test(SincronizacionLicencias::class)
            ->dispatch('corrida-seleccionada', id: $anterior->id)
            ->assertSet('corridaId', $anterior->id)
            ->assertSee("Corrida #{$anterior->id}")
            ->assertSee('Microsoft Graph respondió 403.');
    }

    public function test_el_total_de_una_licencia_de_microsoft_no_se_edita_pero_el_nombre_si(): void
    {
        $licencia = Licencia::factory()->deMicrosoft(partNumber: 'ENTERPRISEPACK')->create(['nombre_licencia' => 'Office 365 E3', 'total_licencias' => 40]);

        Livewire::test(EditLicencia::class, ['record' => $licencia->id])
            ->assertFormFieldIsDisabled('total_licencias')
            ->fillForm(['nombre_licencia' => 'Office 365 E3 (Capital)', 'total_licencias' => 1])
            ->call('save')
            ->assertHasNoFormErrors();

        $licencia->refresh();
        $this->assertSame('Office 365 E3 (Capital)', $licencia->nombre_licencia);
        $this->assertSame(40, $licencia->total_licencias);
        $this->assertTrue($licencia->nombre_editado);
    }

    public function test_la_tabla_de_licencias_muestra_las_cantidades_de_microsoft(): void
    {
        $intune = Licencia::factory()->deMicrosoft(partNumber: 'INTUNE_A')->create([
            'nombre_licencia' => 'Intune',
            'total_licencias' => 1,
            'consumidas' => 2,
            'en_advertencia' => 39,
        ]);
        $manual = Licencia::factory()->create(['nombre_licencia' => 'Adobe Acrobat', 'categoria' => 'ADOBE', 'total_licencias' => 5]);

        Livewire::test(ListLicencias::class)
            ->assertCanSeeTableRecords([$intune, $manual])
            ->assertTableColumnStateSet('asignadas_mostradas', 2, $intune)
            ->assertTableColumnStateSet('disponibles_mostradas', 0, $intune)
            ->assertTableColumnStateSet('en_advertencia', 39, $intune)
            ->assertTableColumnStateSet('asignadas_mostradas', 0, $manual)
            ->assertTableColumnStateSet('disponibles_mostradas', 5, $manual);
    }
}

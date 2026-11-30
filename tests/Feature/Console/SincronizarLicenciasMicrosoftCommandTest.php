<?php

namespace Tests\Feature\Console;

use App\Enums\TipoSincronizacionGraph;
use App\Jobs\SincronizarLicenciasMicrosoftJob;
use App\Models\GraphSetting;
use App\Models\GraphSyncRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\MicrosoftGraph\FalsificaMicrosoftGraph;
use Tests\TestCase;

class SincronizarLicenciasMicrosoftCommandTest extends TestCase
{
    use FalsificaMicrosoftGraph;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_encola_una_corrida_programada(): void
    {
        $this->configurarConexion();

        $this->artisan('microsoft:sincronizar-licencias')->assertSuccessful();

        $corrida = GraphSyncRun::query()->sole();
        $this->assertTrue($corrida->programada);
        $this->assertSame(TipoSincronizacionGraph::Completa, $corrida->tipo);
        Queue::assertPushed(SincronizarLicenciasMicrosoftJob::class);
    }

    public function test_no_hace_nada_con_la_integracion_desactivada(): void
    {
        GraphSetting::query()->create(['activo' => false]);

        $this->artisan('microsoft:sincronizar-licencias')->assertSuccessful();

        $this->assertDatabaseCount('graph_sync_runs', 0);
        Queue::assertNothingPushed();
    }

    public function test_usa_el_mismo_candado_que_el_panel(): void
    {
        $this->configurarConexion();
        GraphSyncRun::factory()->enCurso()->create();

        $this->artisan('microsoft:sincronizar-licencias --tipo=catalogo')
            ->expectsOutputToContain('Ya hay una sincronización en curso')
            ->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_rechaza_un_tipo_invalido(): void
    {
        $this->artisan('microsoft:sincronizar-licencias --tipo=otro')->assertFailed();
    }

    public function test_el_trabajo_fallido_cierra_la_corrida(): void
    {
        $corrida = GraphSyncRun::factory()->enCurso()->create();

        (new SincronizarLicenciasMicrosoftJob($corrida))->failed(new \RuntimeException('timeout'));

        $this->assertFalse($corrida->refresh()->estaEnCurso());
        $this->assertSame('interrumpida', $corrida->error_codigo);
    }
}

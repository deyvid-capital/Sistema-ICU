<?php

namespace Tests\Feature\MicrosoftGraph;

use App\Enums\EstadoSincronizacionGraph;
use App\Enums\OrigenLicencia;
use App\Enums\TipoIncidenciaGraph;
use App\Enums\TipoSincronizacionGraph;
use App\Models\GraphSetting;
use App\Models\GraphSyncRun;
use App\Models\Licencia;
use App\Models\LicenciaUsuario;
use App\Models\User;
use App\Notifications\CriticalEventNotification;
use App\Services\MicrosoftGraph\EjecutarSincronizacionGraph;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SincronizacionLicenciasGraphTest extends TestCase
{
    use FalsificaMicrosoftGraph;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();
        Notification::fake();
        $this->configurarConexion();
    }

    private function sincronizar(TipoSincronizacionGraph $tipo = TipoSincronizacionGraph::Completa): GraphSyncRun
    {
        $servicio = app(EjecutarSincronizacionGraph::class);
        $corrida = $servicio->iniciar($tipo);

        $this->assertNotNull($corrida);

        return $servicio->ejecutar($corrida)->refresh();
    }

    public function test_crea_las_licencias_del_catalogo_con_el_nombre_del_mapa_o_el_codigo(): void
    {
        $this->falsificarGraph([
            $this->sku(self::SKU_E3, 'ENTERPRISEPACK', total: 40, consumidas: 35),
            $this->sku(self::SKU_NUEVO, 'SKU_QUE_ICU_NO_CONOCE', total: 5, consumidas: 1),
        ]);

        $corrida = $this->sincronizar(TipoSincronizacionGraph::Catalogo);

        $this->assertSame(EstadoSincronizacionGraph::Correcta, $corrida->estado);
        $this->assertSame(2, $corrida->contador('licencias_creadas'));

        $e3 = Licencia::query()->where('graph_sku_id', self::SKU_E3)->firstOrFail();
        $this->assertSame('Office 365 E3', $e3->nombre_licencia);
        $this->assertSame(40, $e3->total_licencias);
        $this->assertSame(35, $e3->consumidas);
        $this->assertSame(OrigenLicencia::Graph, $e3->origen);
        $this->assertSame('MICROSOFT', $e3->categoria);
        $this->assertSame('EXCHANGE_S_ENTERPRISE', $e3->planes_servicio[0]['nombre']);

        $this->assertDatabaseHas('licencias', ['graph_sku_id' => self::SKU_NUEVO, 'nombre_licencia' => 'SKU_QUE_ICU_NO_CONOCE']);
        $this->assertSinEscriturasAGraph();
    }

    public function test_reutiliza_la_licencia_cargada_a_mano_por_nombre_conocido_sin_duplicar(): void
    {
        $existente = Licencia::factory()->create(['nombre_licencia' => 'Exchange Online (Plan 1)', 'categoria' => 'MICROSOFT', 'descripcion' => 'Cargada por el seeder', 'total_licencias' => 7]);

        $this->falsificarGraph([$this->sku(self::SKU_EXCHANGE, 'EXCHANGESTANDARD', total: 9)]);

        $this->sincronizar(TipoSincronizacionGraph::Catalogo);

        $this->assertSame(1, Licencia::query()->count());
        $existente->refresh();
        $this->assertSame(self::SKU_EXCHANGE, $existente->graph_sku_id);
        $this->assertSame(OrigenLicencia::Graph, $existente->origen);
        $this->assertSame(9, $existente->total_licencias);
        $this->assertSame('Exchange Online (Plan 1)', $existente->nombre_licencia);
        $this->assertSame('Cargada por el seeder', $existente->descripcion);
    }

    public function test_segunda_corrida_actualiza_la_misma_fila_y_conserva_el_nombre_editado(): void
    {
        $this->falsificarGraph([$this->sku(self::SKU_NUEVO, 'SKU_RARO', total: 5)]);
        $this->sincronizar(TipoSincronizacionGraph::Catalogo);

        $licencia = Licencia::query()->where('graph_sku_id', self::SKU_NUEVO)->firstOrFail();
        $licencia->update(['nombre_licencia' => 'Nombre puesto en ICU']);
        $this->assertTrue($licencia->refresh()->nombre_editado);

        $this->falsificarGraph([$this->sku(self::SKU_NUEVO, 'SKU_RARO', total: 8)]);
        $corrida = $this->sincronizar(TipoSincronizacionGraph::Catalogo);

        $this->assertSame(0, $corrida->contador('licencias_creadas'));
        $this->assertSame(1, $corrida->contador('licencias_actualizadas'));
        $this->assertSame(1, Licencia::query()->count());
        $this->assertSame('Nombre puesto en ICU', $licencia->refresh()->nombre_licencia);
        $this->assertSame(8, $licencia->total_licencias);
    }

    public function test_desactiva_la_licencia_de_microsoft_que_ya_no_viene_y_no_toca_otras_categorias(): void
    {
        $retirada = Licencia::factory()->deMicrosoft(self::SKU_EXCHANGE, 'EXCHANGESTANDARD')->create();
        $adobe = Licencia::factory()->create(['categoria' => 'ADOBE', 'estado' => true]);

        $this->falsificarGraph([$this->sku(self::SKU_E3, 'ENTERPRISEPACK')]);
        $corrida = $this->sincronizar(TipoSincronizacionGraph::Catalogo);

        $this->assertSame(1, $corrida->contador('licencias_desactivadas'));
        $this->assertFalse($retirada->refresh()->estado);
        $this->assertModelExists($retirada);
        $this->assertTrue($adobe->refresh()->estado);
    }

    public function test_no_desactiva_licencias_si_el_catalogo_fallo(): void
    {
        $licencia = Licencia::factory()->deMicrosoft(self::SKU_EXCHANGE, 'EXCHANGESTANDARD')->create();

        $this->falsificarGraph([], respuestaCatalogo: Http::response(['error' => ['code' => 'InternalServerError']], 500));
        $corrida = $this->sincronizar();

        $this->assertSame(EstadoSincronizacionGraph::Fallida, $corrida->estado);
        $this->assertFalse($corrida->catalogo_completo);
        $this->assertTrue($licencia->refresh()->estado);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/users'));
    }

    public function test_un_cupo_superado_se_guarda_igual_con_aviso(): void
    {
        $this->falsificarGraph([$this->sku(self::SKU_E3, 'ENTERPRISEPACK', total: 2, consumidas: 5)]);

        $corrida = $this->sincronizar(TipoSincronizacionGraph::Catalogo);

        $this->assertSame(EstadoSincronizacionGraph::Correcta, $corrida->estado);
        $this->assertSame(1, $corrida->contador('licencias_con_aviso'));
        $this->assertDatabaseHas('graph_sync_incidencias', ['tipo' => TipoIncidenciaGraph::Cupo->value, 'identificador' => 'ENTERPRISEPACK']);
        $this->assertDatabaseHas('licencias', ['graph_sku_id' => self::SKU_E3, 'total_licencias' => 2, 'consumidas' => 5]);
    }

    public function test_empareja_por_correo_y_crea_asignaciones_sin_tocar_la_ficha(): void
    {
        $usuario = User::factory()->create(['email' => 'Ana.Perez@capitalsafi.com', 'name' => 'Ana en ICU', 'acceso_habilitado' => false]);
        $sinLicencias = User::factory()->create(['email' => 'luis@capitalsafi.com']);

        $this->falsificarGraph(
            [$this->sku(self::SKU_E3, 'ENTERPRISEPACK'), $this->sku(self::SKU_EXCHANGE, 'EXCHANGESTANDARD')],
            [[
                $this->cuenta('ana.perez@capitalsafi.com', [self::SKU_E3, self::SKU_EXCHANGE], id: '00000000-0000-0000-0000-0000000000a1'),
                $this->cuenta('luis@capitalsafi.com', []),
            ]],
        );

        $corrida = $this->sincronizar();

        $this->assertSame(EstadoSincronizacionGraph::Correcta, $corrida->estado);
        $this->assertSame(2, $corrida->contador('usuarios_emparejados'));
        $this->assertSame(2, $corrida->contador('asignaciones_creadas'));

        $usuario->refresh();
        $this->assertSame('00000000-0000-0000-0000-0000000000a1', $usuario->graph_user_id);
        $this->assertSame('Ana en ICU', $usuario->name);
        $this->assertSame('Ana.Perez@capitalsafi.com', $usuario->email);
        $this->assertFalse($usuario->acceso_habilitado);

        $asignacion = LicenciaUsuario::query()->where('usuario_id', $usuario->id)->firstOrFail();
        $this->assertSame(OrigenLicencia::Graph, $asignacion->origen);
        $this->assertTrue($asignacion->estado);
        $this->assertTrue($asignacion->fecha->isToday());
        $this->assertSame(0, LicenciaUsuario::query()->where('usuario_id', $sinLicencias->id)->count());
    }

    public function test_usa_el_upn_si_mail_viene_vacio(): void
    {
        $usuario = User::factory()->create(['email' => 'sinmail@capitalsafi.com']);

        $cuenta = $this->cuenta('sinmail@capitalsafi.com', [self::SKU_E3]);
        $cuenta['mail'] = null;

        $this->falsificarGraph([$this->sku(self::SKU_E3, 'ENTERPRISEPACK')], [[$cuenta]]);
        $this->sincronizar();

        $this->assertDatabaseHas('licencias_usuarios', ['usuario_id' => $usuario->id, 'origen' => 'graph']);
    }

    public function test_no_crea_usuarios_y_deja_incidencia_sin_ficha(): void
    {
        $this->falsificarGraph(
            [$this->sku(self::SKU_E3, 'ENTERPRISEPACK')],
            [[$this->cuenta('nuevo@capitalsafi.com', [self::SKU_E3])]],
        );

        $antes = User::query()->count();
        $corrida = $this->sincronizar();

        $this->assertSame($antes, User::query()->count());
        $this->assertSame(EstadoSincronizacionGraph::Correcta, $corrida->estado);
        $this->assertSame(1, $corrida->contador('usuarios_sin_ficha'));

        $incidencia = $corrida->incidencias()->where('tipo', TipoIncidenciaGraph::UsuarioSinFicha)->firstOrFail();
        $this->assertSame('nuevo@capitalsafi.com', $incidencia->identificador);
        $this->assertSame(['Office 365 E3'], $incidencia->detalle['licencias']);
    }

    public function test_excluye_invitados_y_otros_dominios(): void
    {
        $invitado = User::factory()->create(['email' => 'externo@gmail.com']);

        $this->falsificarGraph(
            [$this->sku(self::SKU_E3, 'ENTERPRISEPACK')],
            [[
                $this->cuenta('externo@gmail.com', [self::SKU_E3], upn: 'externo_gmail.com#EXT#@capitalsafi.com'),
                $this->cuenta('guest@capitalsafi.com', [self::SKU_E3], tipo: 'Guest'),
                $this->cuenta('alguien@otrodominio.com', [self::SKU_E3]),
            ]],
        );

        $corrida = $this->sincronizar();

        $this->assertSame(0, $corrida->contador('usuarios_leidos'));
        $this->assertNull($invitado->refresh()->graph_user_id);
        $this->assertSame(0, LicenciaUsuario::query()->count());

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/users')
            && str_contains(urldecode($request->url()), "endswith(userPrincipalName,'@capitalsafi.com')")
            && $request->header('ConsistencyLevel') === ['eventual']);
    }

    public function test_respeta_la_asignacion_manual_y_apaga_solo_las_de_graph_que_ya_no_vienen(): void
    {
        $usuario = User::factory()->create(['email' => 'eva@capitalsafi.com']);
        $e3 = Licencia::factory()->deMicrosoft(self::SKU_E3, 'ENTERPRISEPACK')->create(['total_licencias' => 10]);
        $exchange = Licencia::factory()->deMicrosoft(self::SKU_EXCHANGE, 'EXCHANGESTANDARD')->create(['total_licencias' => 10]);
        $adobe = Licencia::factory()->create(['categoria' => 'ADOBE', 'estado' => true, 'total_licencias' => 10]);

        $manual = LicenciaUsuario::query()->create(['usuario_id' => $usuario->id, 'licencia_id' => $e3->id, 'estado' => true, 'fecha' => '2026-01-10']);
        $deGraph = LicenciaUsuario::query()->create(['usuario_id' => $usuario->id, 'licencia_id' => $exchange->id, 'estado' => true, 'origen' => 'graph']);
        $deAdobe = LicenciaUsuario::query()->create(['usuario_id' => $usuario->id, 'licencia_id' => $adobe->id, 'estado' => true]);

        // Microsoft ya no le asigna nada.
        $this->falsificarGraph(
            [$this->sku(self::SKU_E3, 'ENTERPRISEPACK'), $this->sku(self::SKU_EXCHANGE, 'EXCHANGESTANDARD')],
            [[$this->cuenta('eva@capitalsafi.com', [])]],
        );

        $corrida = $this->sincronizar();

        $this->assertSame(1, $corrida->contador('asignaciones_desactivadas'));
        $this->assertTrue($manual->refresh()->estado);
        $this->assertSame(OrigenLicencia::Manual, $manual->origen);
        $this->assertSame('2026-01-10', $manual->fecha->toDateString());
        $this->assertFalse($deGraph->refresh()->estado);
        $this->assertNull($deGraph->deleted_at);
        $this->assertTrue($deAdobe->refresh()->estado);
    }

    public function test_reactiva_la_asignacion_de_graph_si_microsoft_vuelve_a_traerla(): void
    {
        $usuario = User::factory()->create(['email' => 'eva@capitalsafi.com']);
        $e3 = Licencia::factory()->deMicrosoft(self::SKU_E3, 'ENTERPRISEPACK')->create(['total_licencias' => 10]);
        $fila = LicenciaUsuario::query()->create(['usuario_id' => $usuario->id, 'licencia_id' => $e3->id, 'estado' => false, 'origen' => 'graph', 'fecha' => '2026-02-01']);

        $this->falsificarGraph([$this->sku(self::SKU_E3, 'ENTERPRISEPACK')], [[$this->cuenta('eva@capitalsafi.com', [self::SKU_E3])]]);
        $corrida = $this->sincronizar();

        $this->assertSame(1, $corrida->contador('asignaciones_reactivadas'));
        $this->assertTrue($fila->refresh()->estado);
        $this->assertSame('2026-02-01', $fila->fecha->toDateString());
        $this->assertSame(1, LicenciaUsuario::query()->count());
    }

    public function test_la_asignacion_no_pasa_por_la_regla_de_cupo_del_formulario(): void
    {
        User::factory()->create(['email' => 'a@capitalsafi.com']);
        User::factory()->create(['email' => 'b@capitalsafi.com']);

        $this->falsificarGraph(
            [$this->sku(self::SKU_E3, 'ENTERPRISEPACK', total: 1, consumidas: 2)],
            [[$this->cuenta('a@capitalsafi.com', [self::SKU_E3]), $this->cuenta('b@capitalsafi.com', [self::SKU_E3])]],
        );

        $corrida = $this->sincronizar();

        $this->assertSame(2, $corrida->contador('asignaciones_creadas'));
        $this->assertSame(2, LicenciaUsuario::query()->where('estado', true)->count());
    }

    public function test_segunda_corrida_con_los_mismos_datos_no_duplica(): void
    {
        User::factory()->create(['email' => 'ana@capitalsafi.com']);
        $skus = [$this->sku(self::SKU_E3, 'ENTERPRISEPACK')];
        $usuarios = [[$this->cuenta('ana@capitalsafi.com', [self::SKU_E3], id: '00000000-0000-0000-0000-0000000000a1')]];

        $this->falsificarGraph($skus, $usuarios);
        $this->sincronizar();

        $this->falsificarGraph($skus, $usuarios);
        $segunda = $this->sincronizar();

        $this->assertSame(0, $segunda->contador('licencias_creadas'));
        $this->assertSame(0, $segunda->contador('asignaciones_creadas'));
        $this->assertSame(1, $segunda->contador('asignaciones_sin_cambio'));
        $this->assertSame(1, Licencia::query()->count());
        $this->assertSame(1, LicenciaUsuario::query()->count());
    }

    public function test_sigue_todas_las_paginas(): void
    {
        User::factory()->create(['email' => 'p1@capitalsafi.com']);
        User::factory()->create(['email' => 'p2@capitalsafi.com']);

        $this->falsificarGraph(
            [$this->sku(self::SKU_E3, 'ENTERPRISEPACK')],
            [[$this->cuenta('p1@capitalsafi.com', [self::SKU_E3])], [$this->cuenta('p2@capitalsafi.com', [self::SKU_E3])]],
        );

        $corrida = $this->sincronizar();

        $this->assertSame(2, $corrida->contador('usuarios_emparejados'));
        $this->assertTrue($corrida->usuarios_completos);
    }

    public function test_una_pagina_fallida_deja_la_corrida_parcial_y_conserva_lo_escrito(): void
    {
        $primero = User::factory()->create(['email' => 'p1@capitalsafi.com']);
        $segundo = User::factory()->create(['email' => 'p2@capitalsafi.com']);
        $e3 = Licencia::factory()->deMicrosoft(self::SKU_E3, 'ENTERPRISEPACK')->create(['total_licencias' => 10]);
        $previa = LicenciaUsuario::query()->create(['usuario_id' => $segundo->id, 'licencia_id' => $e3->id, 'estado' => true, 'origen' => 'graph']);

        $this->falsificarGraph(
            [$this->sku(self::SKU_E3, 'ENTERPRISEPACK')],
            [[$this->cuenta('p1@capitalsafi.com', [self::SKU_E3])], Http::response(['error' => ['code' => 'BadGateway']], 502)],
        );

        $corrida = $this->sincronizar();

        $this->assertSame(EstadoSincronizacionGraph::Parcial, $corrida->estado);
        $this->assertFalse($corrida->usuarios_completos);
        $this->assertDatabaseHas('licencias_usuarios', ['usuario_id' => $primero->id, 'licencia_id' => $e3->id, 'estado' => true]);
        $this->assertTrue($previa->refresh()->estado);
        $this->assertDatabaseHas('graph_sync_incidencias', ['graph_sync_run_id' => $corrida->id, 'tipo' => 'http', 'corrida_continuo' => false]);
    }

    public function test_reintenta_un_429_respetando_retry_after(): void
    {
        User::factory()->create(['email' => 'ana@capitalsafi.com']);

        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => $this->tokenFalso(), 'expires_in' => 3599]),
            'graph.microsoft.com/v1.0/subscribedSkus*' => Http::sequence()
                ->push(['error' => ['code' => 'TooManyRequests']], 429, ['Retry-After' => '7'])
                ->push(['value' => [$this->sku(self::SKU_E3, 'ENTERPRISEPACK')]]),
            'graph.microsoft.com/v1.0/users*' => Http::response(['value' => [$this->cuenta('ana@capitalsafi.com', [self::SKU_E3])]]),
        ]);

        $corrida = $this->sincronizar();

        $this->assertSame(EstadoSincronizacionGraph::Correcta, $corrida->estado);
        Sleep::assertSlept(fn ($duracion): bool => (int) $duracion->totalSeconds === 7);
    }

    public function test_los_reintentos_tienen_tope(): void
    {
        config(['services.msgraph.reintentos' => 2]);

        $this->falsificarGraph([], respuestaCatalogo: Http::response(['error' => ['code' => 'TooManyRequests']], 429));

        $corrida = $this->sincronizar(TipoSincronizacionGraph::Catalogo);

        $this->assertSame(EstadoSincronizacionGraph::Fallida, $corrida->estado);
        Http::assertSentCount(1 + 3);
        $this->assertDatabaseHas('graph_sync_incidencias', ['graph_sync_run_id' => $corrida->id, 'tipo' => 'throttling']);
    }

    public function test_un_401_renueva_el_token_una_vez(): void
    {
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => $this->tokenFalso(), 'expires_in' => 3599]),
            'graph.microsoft.com/v1.0/subscribedSkus*' => Http::sequence()
                ->push(['error' => ['code' => 'InvalidAuthenticationToken']], 401)
                ->push(['value' => [$this->sku(self::SKU_E3, 'ENTERPRISEPACK')]]),
        ]);

        $corrida = $this->sincronizar(TipoSincronizacionGraph::Catalogo);

        $this->assertSame(EstadoSincronizacionGraph::Correcta, $corrida->estado);
        Http::assertSentCount(4);
    }

    public function test_un_401_repetido_hace_fallar_la_corrida(): void
    {
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => $this->tokenFalso(), 'expires_in' => 3599]),
            'graph.microsoft.com/*' => Http::response(['error' => ['code' => 'InvalidAuthenticationToken']], 401),
        ]);

        $corrida = $this->sincronizar();

        $this->assertSame(EstadoSincronizacionGraph::Fallida, $corrida->estado);
        $this->assertSame('http_401', $corrida->error_codigo);
    }

    public function test_un_403_detiene_la_corrida_y_explica_el_permiso(): void
    {
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => $this->tokenFalso(), 'expires_in' => 3599]),
            'graph.microsoft.com/*' => Http::response(['error' => ['code' => 'Authorization_RequestDenied']], 403, ['request-id' => 'req-123']),
        ]);

        $corrida = $this->sincronizar();

        $this->assertSame(EstadoSincronizacionGraph::Fallida, $corrida->estado);
        $this->assertSame('http_403', $corrida->error_codigo);
        $this->assertSame('req-123', $corrida->request_id);
        $this->assertStringContainsString('permiso', $corrida->error_resumen);
    }

    public function test_un_fallo_de_token_hace_fallar_la_corrida_sin_secretos_en_el_registro(): void
    {
        Http::fake([
            'login.microsoftonline.com/*' => Http::response([
                'error' => 'invalid_client',
                'error_description' => "AADSTS7000215: Invalid client secret provided.\r\nTrace ID: abc",
            ], 401),
        ]);

        $corrida = $this->sincronizar();

        $this->assertSame(EstadoSincronizacionGraph::Fallida, $corrida->estado);
        $this->assertSame('AADSTS7000215: Invalid client secret provided.', $corrida->error_resumen);
        $this->assertStringNotContainsString('Secreto-De-Prueba', json_encode($corrida->toArray()));
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'graph.microsoft.com'));
    }

    public function test_asignaciones_solas_exigen_un_catalogo_previo(): void
    {
        $this->falsificarGraph([]);

        $corrida = $this->sincronizar(TipoSincronizacionGraph::Asignaciones);

        $this->assertSame(EstadoSincronizacionGraph::Fallida, $corrida->estado);
        $this->assertSame('sin_catalogo', $corrida->error_codigo);
    }

    public function test_no_arranca_si_ya_hay_una_corrida_en_curso_ni_si_esta_inactiva(): void
    {
        GraphSyncRun::factory()->enCurso()->create();

        $this->assertNull(app(EjecutarSincronizacionGraph::class)->iniciar(TipoSincronizacionGraph::Completa));

        GraphSyncRun::query()->delete();
        config(['services.msgraph.activo' => false]);
        GraphSetting::query()->update(['activo' => false]);

        $this->assertNull(app(EjecutarSincronizacionGraph::class)->iniciar(TipoSincronizacionGraph::Completa));
    }

    public function test_una_corrida_huerfana_no_bloquea_para_siempre(): void
    {
        $huerfana = GraphSyncRun::factory()->enCurso()->create(['created_at' => now()->subHours(3)]);

        $nueva = app(EjecutarSincronizacionGraph::class)->iniciar(TipoSincronizacionGraph::Catalogo);

        $this->assertNotNull($nueva);
        $this->assertSame(EstadoSincronizacionGraph::Fallida, $huerfana->refresh()->estado);
    }

    public function test_un_alta_manual_simultanea_se_respeta(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@capitalsafi.com']);
        $e3 = Licencia::factory()->deMicrosoft(self::SKU_E3, 'ENTERPRISEPACK')->create(['total_licencias' => 10]);

        // El panel guarda la misma asignación mientras la corrida está en marcha.
        LicenciaUsuario::query()->create(['usuario_id' => $usuario->id, 'licencia_id' => $e3->id, 'estado' => true]);

        $this->falsificarGraph([$this->sku(self::SKU_E3, 'ENTERPRISEPACK')], [[$this->cuenta('ana@capitalsafi.com', [self::SKU_E3])]]);
        $this->sincronizar();

        $this->assertSame(1, LicenciaUsuario::query()->count());
        $fila = LicenciaUsuario::query()->firstOrFail();
        $this->assertSame(OrigenLicencia::Manual, $fila->origen);
        $this->assertNotNull($fila->last_seen_at);
    }

    public function test_un_conflicto_de_cuenta_no_reasigna_el_graph_id(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@capitalsafi.com']);
        DB::table('users')->where('id', $usuario->id)->update(['graph_user_id' => '00000000-0000-0000-0000-00000000aaaa']);

        $this->falsificarGraph(
            [$this->sku(self::SKU_E3, 'ENTERPRISEPACK')],
            [[$this->cuenta('ana@capitalsafi.com', [self::SKU_E3], id: '00000000-0000-0000-0000-00000000bbbb')]],
        );

        $corrida = $this->sincronizar();

        $this->assertSame(EstadoSincronizacionGraph::Parcial, $corrida->estado);
        $this->assertSame('00000000-0000-0000-0000-00000000aaaa', $usuario->refresh()->graph_user_id);
        $this->assertSame(0, LicenciaUsuario::query()->count());
        $this->assertDatabaseHas('graph_sync_incidencias', ['tipo' => TipoIncidenciaGraph::ConflictoGraphId->value]);
    }

    public function test_avisa_tras_dos_corridas_fallidas_seguidas(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']));

        GraphSyncRun::factory()->fallida()->create();

        Http::fake(['login.microsoftonline.com/*' => Http::response(['error' => 'invalid_client'], 401)]);
        $this->sincronizar();

        Notification::assertSentTo($admin, CriticalEventNotification::class);
    }

    /**
     * Salida real de Get-MgSubscribedSku del tenant (2026-11-30):
     * [skuPartNumber, total (enabled), asignadas (consumed), suspendidas, advertencia].
     *
     * @return list<array{0: string, 1: int, 2: int, 3: int, 4: int}>
     */
    private function catalogoDelTenant(): array
    {
        return [
            ['VISIOCLIENT', 1, 1, 0, 0],
            ['STREAM', 1000000, 1, 0, 0],
            ['CPC_E_4C_16GB_128GB', 6, 6, 0, 6],
            ['Office_365_E3_(no_Teams)', 38, 0, 38, 0],
            ['POWER_BI_PRO', 15, 5, 0, 0],
            ['Microsoft_365_Copilot', 36, 36, 0, 0],
            ['DYN365_AI_SERVICE_INSIGHTS', 10000, 1, 0, 0],
            ['WINDOWS_STORE', 0, 0, 0, 0],
            ['ENTERPRISEPACK', 1, 1, 1, 0],
            ['Microsoft_365_E3_(no_Teams)', 1, 1, 0, 0],
            ['FLOW_FREE', 10000, 37, 0, 0],
            ['SHAREPOINTSTORAGE', 200, 0, 250, 0],
            ['SPE_E5_NOPSTNCONF', 40, 40, 0, 0],
            ['EXCHANGESTANDARD', 7, 7, 0, 0],
            ['DYN365_ENTERPRISE_P1_IW', 10000, 1, 0, 0],
            ['POWER_BI_STANDARD', 1000000, 24, 0, 0],
            ['INTUNE_A', 1, 2, 0, 39],
            ['Power_Automate_per_process', 1, 0, 0, 0],
            ['AX7_USER_TRIAL', 10000, 0, 0, 0],
            ['TEAMS_ESSENTIALS_AAD', 1, 1, 38, 0],
            ['AAD_PREMIUM', 1, 2, 0, 39],
            ['CPC_B_4C_16RAM_128GB', 0, 0, 6, 0],
            ['POWERAUTOMATE_ATTENDED_RPA', 2, 2, 0, 0],
            ['POWERAPPS_DEV', 10000, 3, 0, 0],
        ];
    }

    public function test_el_catalogo_real_del_tenant_entra_completo_con_nombres_y_cantidades(): void
    {
        $skus = array_map(function (array $fila): array {
            [$codigo, $total, $asignadas, $suspendidas, $advertencia] = $fila;
            $sku = $this->sku((string) str()->uuid(), $codigo, total: $total, consumidas: $asignadas);
            $sku['prepaidUnits']['suspended'] = $suspendidas;
            $sku['prepaidUnits']['warning'] = $advertencia;

            return $sku;
        }, $this->catalogoDelTenant());

        $this->falsificarGraph($skus);
        $corrida = $this->sincronizar(TipoSincronizacionGraph::Catalogo);

        $this->assertSame(24, $corrida->contador('licencias_creadas'));
        $this->assertSame(24, Licencia::query()->count());

        // Ninguna queda con el código técnico como nombre: todas están en el mapa.
        $this->assertSame(0, Licencia::query()->whereColumn('nombre_licencia', 'sku_part_number')->count());

        $intune = Licencia::query()->where('sku_part_number', 'INTUNE_A')->firstOrFail();
        $this->assertSame('Intune', $intune->nombre_licencia);
        $this->assertSame(1, $intune->total_licencias);
        $this->assertSame(2, $intune->asignadasParaMostrar());
        $this->assertSame(0, $intune->disponiblesParaMostrar());
        $this->assertSame(39, $intune->en_advertencia);

        $copilot = Licencia::query()->where('sku_part_number', 'Microsoft_365_Copilot')->firstOrFail();
        $this->assertSame(36, $copilot->total_licencias);
        $this->assertSame(36, $copilot->asignadasParaMostrar());

        $sinTeams = Licencia::query()->where('sku_part_number', 'Office_365_E3_(no_Teams)')->firstOrFail();
        $this->assertSame(38, $sinTeams->suspendidas);
        $this->assertSame(38, $sinTeams->disponiblesParaMostrar());

        // Cupo superado en Microsoft (INTUNE_A y AAD_PREMIUM): se guardan igual con aviso.
        $this->assertSame(2, $corrida->incidencias()->where('tipo', TipoIncidenciaGraph::Cupo)->count());
    }
}

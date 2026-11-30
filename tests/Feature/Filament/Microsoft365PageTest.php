<?php

namespace Tests\Feature\Filament;

use App\Enums\DominioActividad;
use App\Enums\ModoCredencialGraph;
use App\Filament\Clusters\Configuracion\Pages\Microsoft365;
use App\Models\GraphSetting;
use App\Models\Licencia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Feature\MicrosoftGraph\FalsificaMicrosoftGraph;
use Tests\Feature\MicrosoftGraph\GeneraCertificados;
use Tests\TestCase;

class Microsoft365PageTest extends TestCase
{
    use FalsificaMicrosoftGraph;
    use GeneraCertificados;
    use RefreshDatabase;

    private const TENANT = '11111111-2222-3333-4444-555555555555';

    private const CLIENTE = '99999999-8888-7777-6666-555555555555';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function entrarComoAdmin(): void
    {
        Gate::before(fn () => true);

        $usuario = User::factory()->create();
        $usuario->assignRole(Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']));

        $this->actingAs($usuario);
    }

    public function test_la_pagina_carga_sin_mostrar_secretos(): void
    {
        $this->entrarComoAdmin();
        $this->configurarConexion(['certificado_password' => 'ClaveDelPfx#9']);

        $this->get(Microsoft365::getUrl(panel: 'admin'))
            ->assertSuccessful()
            ->assertSee('Conexión con Microsoft 365')
            ->assertSee(self::TENANT)
            ->assertSee('Secreto guardado')
            ->assertDontSee('Secreto-De-Prueba~123')
            ->assertDontSee('ClaveDelPfx#9');
    }

    public function test_un_usuario_sin_permiso_no_abre_la_pagina(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs(User::factory()->create())
            ->get(Microsoft365::getUrl(panel: 'admin'))
            ->assertForbidden();
    }

    public function test_guardar_cifra_el_secreto_y_la_auditoria_no_lo_registra(): void
    {
        $this->entrarComoAdmin();

        Livewire::test(Microsoft365::class)
            ->fillForm([
                'activo' => true,
                'tenant_id' => self::TENANT,
                'client_id' => self::CLIENTE,
                'dominio' => 'CapitalSafi.com',
                'modo_credencial' => ModoCredencialGraph::Secreto->value,
                'client_secret' => 'Nuevo~Secreto',
            ])
            ->call('guardar')
            ->assertHasNoFormErrors();

        $configuracion = GraphSetting::query()->firstOrFail();
        $this->assertSame('capitalsafi.com', $configuracion->dominio);
        $this->assertSame('Nuevo~Secreto', $configuracion->client_secret);
        $this->assertStringNotContainsString('Nuevo~Secreto', (string) DB::table('graph_settings')->value('client_secret'));

        $registro = Activity::query()->where('log_name', DominioActividad::Configuracion->value)->latest('id')->firstOrFail();
        $this->assertSame('microsoft_365', $registro->properties['seccion']);
        $this->assertTrue($registro->properties['secreto_actualizado']);
        $this->assertStringNotContainsString('Nuevo~Secreto', json_encode($registro->toArray()));
        $this->assertArrayNotHasKey('client_secret', $registro->attribute_changes['attributes'] ?? []);
    }

    public function test_dejar_el_secreto_vacio_conserva_el_anterior(): void
    {
        $this->entrarComoAdmin();
        $this->configurarConexion();

        Livewire::test(Microsoft365::class)
            ->fillForm(['client_secret' => null, 'dominio' => 'capitalsafi.com'])
            ->call('guardar')
            ->assertHasNoFormErrors();

        $this->assertSame('Secreto-De-Prueba~123', GraphSetting::query()->firstOrFail()->client_secret);
    }

    public function test_valida_uuid_y_dominio(): void
    {
        $this->entrarComoAdmin();

        Livewire::test(Microsoft365::class)
            ->fillForm([
                'activo' => true,
                'tenant_id' => 'no-es-uuid',
                'client_id' => self::CLIENTE,
                'dominio' => '@capitalsafi.com',
                'modo_credencial' => ModoCredencialGraph::Secreto->value,
                'client_secret' => 'x',
            ])
            ->call('guardar')
            ->assertHasFormErrors(['tenant_id' => 'regex', 'dominio' => 'regex']);

        $this->assertDatabaseCount('graph_settings', 0);
    }

    public function test_activa_en_modo_certificado_exige_el_archivo(): void
    {
        $this->entrarComoAdmin();

        Livewire::test(Microsoft365::class)
            ->fillForm([
                'activo' => true,
                'tenant_id' => self::TENANT,
                'client_id' => self::CLIENTE,
                'dominio' => 'capitalsafi.com',
                'modo_credencial' => ModoCredencialGraph::Certificado->value,
            ])
            ->call('guardar')
            ->assertHasFormErrors(['certificado' => 'required']);
    }

    public function test_subir_un_pfx_lo_guarda_cifrado_y_calcula_la_huella(): void
    {
        $this->entrarComoAdmin();
        ['pfx' => $pfx, 'huella' => $huella] = $this->certificadoDePrueba('Clave#1');

        Livewire::test(Microsoft365::class)
            ->fillForm([
                'activo' => true,
                'tenant_id' => self::TENANT,
                'client_id' => self::CLIENTE,
                'dominio' => 'capitalsafi.com',
                'modo_credencial' => ModoCredencialGraph::Certificado->value,
                'certificado' => UploadedFile::fake()->createWithContent('icu.pfx', $pfx),
                'certificado_password' => 'Clave#1',
            ])
            ->call('guardar')
            ->assertHasNoFormErrors();

        $configuracion = GraphSetting::query()->firstOrFail();
        $this->assertSame($huella, $configuracion->certificado_huella);
        $this->assertSame('icu.pfx', $configuracion->certificado_nombre);
        $this->assertSame('Clave#1', $configuracion->certificado_password);
        Storage::disk('local')->assertExists($configuracion->certificado_ruta);
        $this->assertNotSame($pfx, Storage::disk('local')->get($configuracion->certificado_ruta));
        $this->assertStringStartsWith('microsoft-graph/', $configuracion->certificado_ruta);
    }

    public function test_reemplazar_el_certificado_borra_el_anterior(): void
    {
        $this->entrarComoAdmin();
        ['pem' => $primero] = $this->certificadoDePrueba();
        ['pem' => $segundo, 'huella' => $huellaNueva] = $this->certificadoDePrueba();

        $formulario = [
            'activo' => true,
            'tenant_id' => self::TENANT,
            'client_id' => self::CLIENTE,
            'dominio' => 'capitalsafi.com',
            'modo_credencial' => ModoCredencialGraph::Certificado->value,
        ];

        Livewire::test(Microsoft365::class)
            ->fillForm($formulario + ['certificado' => UploadedFile::fake()->createWithContent('uno.pem', $primero)])
            ->call('guardar');

        $rutaAnterior = GraphSetting::query()->firstOrFail()->certificado_ruta;

        Livewire::test(Microsoft365::class)
            ->fillForm($formulario + ['certificado' => UploadedFile::fake()->createWithContent('dos.pem', $segundo)])
            ->call('guardar')
            ->assertHasNoFormErrors();

        $this->assertSame($huellaNueva, GraphSetting::query()->firstOrFail()->certificado_huella);
        Storage::disk('local')->assertMissing($rutaAnterior);
    }

    public function test_un_certificado_invalido_no_se_guarda(): void
    {
        $this->entrarComoAdmin();
        ['pfx' => $pfx] = $this->certificadoDePrueba('Clave#1');

        Livewire::test(Microsoft365::class)
            ->fillForm([
                'activo' => true,
                'tenant_id' => self::TENANT,
                'client_id' => self::CLIENTE,
                'dominio' => 'capitalsafi.com',
                'modo_credencial' => ModoCredencialGraph::Certificado->value,
                'certificado' => UploadedFile::fake()->createWithContent('icu.pfx', $pfx),
                'certificado_password' => 'incorrecta',
            ])
            ->call('guardar')
            ->assertHasErrors(['data.certificado']);

        $this->assertDatabaseCount('graph_settings', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('microsoft-graph'));
    }

    public function test_probar_conexion_guarda_el_resultado_y_no_escribe_licencias(): void
    {
        $this->entrarComoAdmin();
        $this->configurarConexion();
        Http::fake(['login.microsoftonline.com/*' => Http::response(['access_token' => $this->tokenFalso(), 'expires_in' => 3599])]);

        Livewire::test(Microsoft365::class)
            ->call('probarConexion')
            ->assertNotified('Conexión correcta');

        $configuracion = GraphSetting::query()->firstOrFail();
        $this->assertTrue($configuracion->ultima_prueba_ok);
        $this->assertNotNull($configuracion->ultima_prueba_en);
        $this->assertSame(0, Licencia::query()->count());
        Http::assertNotSent(fn ($request): bool => str_contains($request->url(), 'graph.microsoft.com'));
    }

    public function test_probar_conexion_avisa_si_faltan_permisos(): void
    {
        $this->entrarComoAdmin();
        $this->configurarConexion();
        Http::fake(['login.microsoftonline.com/*' => Http::response(['access_token' => $this->tokenFalso(['User.Read.All']), 'expires_in' => 3599])]);

        Livewire::test(Microsoft365::class)->call('probarConexion');

        $configuracion = GraphSetting::query()->firstOrFail();
        $this->assertFalse($configuracion->ultima_prueba_ok);
        $this->assertStringContainsString('LicenseAssignment.Read.All', $configuracion->ultima_prueba_mensaje);
    }

    public function test_probar_conexion_con_la_integracion_desactivada_no_pide_token(): void
    {
        $this->entrarComoAdmin();
        $this->configurarConexion(['activo' => false]);
        Http::fake();

        Livewire::test(Microsoft365::class)->call('probarConexion');

        Http::assertNothingSent();
    }

    public function test_quitar_el_certificado_borra_el_archivo(): void
    {
        $this->entrarComoAdmin();
        Storage::disk('local')->put('microsoft-graph/certificado-x.pem.enc', 'cifrado');
        $this->configurarConexion(['activo' => false, 'certificado_ruta' => 'microsoft-graph/certificado-x.pem.enc', 'certificado_huella' => 'ABCD1234']);

        Livewire::test(Microsoft365::class)->call('quitarCertificado');

        $this->assertNull(GraphSetting::query()->firstOrFail()->certificado_ruta);
        Storage::disk('local')->assertMissing('microsoft-graph/certificado-x.pem.enc');
    }
}

<?php

namespace SistemaIcu\Documentacion\Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use SistemaIcu\Documentacion\Contenido\Capitulo;
use SistemaIcu\Documentacion\Contenido\Guia;
use SistemaIcu\Documentacion\Contenido\Seccion;
use SistemaIcu\Documentacion\DocumentacionServiceProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class GuiaUsuarioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->app->instance(Guia::class, new Guia(__DIR__.'/Fixtures/docs'));
    }

    public function test_sin_sesion_la_guia_manda_al_login_del_panel(): void
    {
        $this->get('/guia')->assertRedirect(route('filament.admin.auth.login'));
        $this->get('/guia/capitulos/general')->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_un_usuario_sin_rol_no_entra_a_la_guia(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/guia')->assertForbidden();
    }

    public function test_el_inicio_muestra_solo_los_capitulos_permitidos(): void
    {
        $this->actingAs($this->usuarioCon([]));

        $this->get('/guia')
            ->assertOk()
            ->assertSee('Capítulo general')
            ->assertDontSee('Capítulo de equipos');

        $this->actingAs($this->usuarioCon(['ViewAny:Equipo']));

        $this->get('/guia')
            ->assertOk()
            ->assertSee('Capítulo general')
            ->assertSee('Capítulo de equipos');
    }

    public function test_un_capitulo_sin_permiso_responde_404_igual_que_uno_inexistente(): void
    {
        $this->actingAs($this->usuarioCon([]));

        $this->get('/guia/capitulos/equipos')->assertNotFound();
        $this->get('/guia/capitulos/equipos/ver')->assertNotFound();
        $this->get('/guia/capitulos/no-existe')->assertNotFound();
        $this->get('/guia/capitulos/general')->assertOk();
    }

    public function test_las_pestanas_muestran_solo_las_secciones_permitidas(): void
    {
        $this->actingAs($this->usuarioCon(['ViewAny:Equipo']));

        $this->get('/guia/capitulos/equipos')
            ->assertOk()
            ->assertSee('Cómo ver el listado de equipos.')
            ->assertDontSee('Registrar equipo');

        $this->get('/guia/capitulos/equipos/registrar')->assertNotFound();

        $this->actingAs($this->usuarioCon(['ViewAny:Equipo', 'Create:Equipo']));

        $this->get('/guia/capitulos/equipos')
            ->assertOk()
            ->assertSee('Ver equipos')
            ->assertSee('Registrar equipo');

        $this->get('/guia/capitulos/equipos/registrar')
            ->assertOk()
            ->assertSee('Cómo registrar un equipo nuevo.');
    }

    public function test_el_permiso_de_una_seccion_no_alcanza_sin_el_del_capitulo(): void
    {
        $this->actingAs($this->usuarioCon(['Create:Equipo']));

        $this->get('/guia/capitulos/equipos/registrar')->assertNotFound();
    }

    public function test_las_reglas_salen_en_su_recuadro_y_el_html_incrustado_se_descarta(): void
    {
        $guia = app(Guia::class);

        $ver = $guia->capitulos()->get('equipos')->secciones[0];
        $this->assertStringContainsString('Cómo ver el listado', $ver->cuerpoHtml());
        $this->assertStringNotContainsString('Regla de solo lectura', $ver->cuerpoHtml());
        $this->assertStringContainsString('Regla de solo lectura', (string) $ver->reglasHtml());

        $bienvenida = $guia->capitulos()->get('general')->secciones[0];
        $this->assertNull($bienvenida->reglasHtml());
        $this->assertStringNotContainsString('<script', $bienvenida->cuerpoHtml());
        $this->assertStringNotContainsString('javascript:', $bienvenida->cuerpoHtml());

        $this->actingAs($this->usuarioCon([]));
        $this->get('/guia/capitulos/general')->assertOk()->assertDontSee('<script>alert', escape: false);
    }

    public function test_las_capturas_del_texto_apuntan_a_la_ruta_autenticada(): void
    {
        $ver = app(Guia::class)->capitulos()->get('equipos')->secciones[0];

        $this->assertSame(['ver-01.webp'], $ver->imagenes());
        $this->assertStringContainsString('/guia/img/equipos/ver-01.webp', $ver->cuerpoHtml());
        $this->assertStringNotContainsString('src="img/', $ver->cuerpoHtml());
    }

    public function test_una_captura_solo_la_recibe_quien_puede_ver_su_capitulo(): void
    {
        $this->get('/guia/img/equipos/ver-01.webp')->assertRedirect(route('filament.admin.auth.login'));

        $this->actingAs($this->usuarioCon([]));
        $this->get('/guia/img/equipos/ver-01.webp')->assertNotFound();

        $this->actingAs($this->usuarioCon(['ViewAny:Equipo']));
        $this->get('/guia/img/equipos/ver-01.webp')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');

        $this->get('/guia/img/equipos/no-existe.webp')->assertNotFound();
        $this->get('/guia/img/equipos/capitulo.php')->assertNotFound();
        $this->get('/guia/img/equipos/..%2Fcapitulo.php')->assertNotFound();
    }

    public function test_los_comandos_de_capturas_no_corren_fuera_de_desarrollo(): void
    {
        $this->artisan('guia:capturar')->assertFailed();
        $this->artisan('guia:preparar-demo')->assertFailed();
    }

    public function test_los_capitulos_salen_por_orden(): void
    {
        $this->assertSame(['general', 'equipos'], app(Guia::class)->capitulos()->keys()->all());
    }

    /**
     * Integridad del contenido real (docs/ del paquete): evita capítulos
     * invisibles por un permiso mal escrito o secciones sin archivo.
     */
    public function test_el_contenido_real_declara_permisos_validos_y_tiene_todos_sus_archivos_y_capturas(): void
    {
        $guia = new Guia(DocumentacionServiceProvider::raiz('docs'));
        $capitulos = $guia->capitulos();

        $this->assertNotEmpty($capitulos);

        $capitulos->each(function (Capitulo $capitulo) use ($guia): void {
            $this->assertNotEmpty($capitulo->secciones, "El capítulo [{$capitulo->slug}] no tiene secciones.");

            $slugs = array_map(fn (Seccion $seccion): string => $seccion->slug, $capitulo->secciones);
            $this->assertSame($slugs, array_unique($slugs), "El capítulo [{$capitulo->slug}] repite secciones.");

            foreach ($capitulo->permisos as $permiso) {
                $this->assertPermisoValido($permiso, $capitulo->slug);
            }

            foreach ($capitulo->secciones as $seccion) {
                $this->assertTrue($seccion->existe(), "Falta el archivo de [{$capitulo->slug}/{$seccion->slug}].");
                $this->assertNotSame('', trim($seccion->markdown()), "[{$capitulo->slug}/{$seccion->slug}] está vacío.");

                foreach ($seccion->permisos as $permiso) {
                    $this->assertPermisoValido($permiso, "{$capitulo->slug}/{$seccion->slug}");
                }
            }

            $citadas = array_merge(...array_map(fn (Seccion $seccion): array => $seccion->imagenes(), $capitulo->secciones));
            $enDisco = $guia->imagenesEnDisco($capitulo->slug);

            $this->assertSame([], array_values(array_diff($citadas, $enDisco)), "[{$capitulo->slug}] cita capturas que no existen: corre guia:capturar.");
            $this->assertSame([], array_values(array_diff($enDisco, $citadas)), "[{$capitulo->slug}] tiene capturas que ninguna sección usa.");
        });
    }

    public function test_todas_las_secciones_reales_cargan_para_quien_tiene_sus_permisos(): void
    {
        $guia = new Guia(DocumentacionServiceProvider::raiz('docs'));
        $this->app->instance(Guia::class, $guia);

        $permisos = $guia->capitulos()
            ->flatMap(fn (Capitulo $capitulo): array => [
                ...$capitulo->permisos,
                ...array_merge(...array_map(fn (Seccion $seccion): array => $seccion->permisos, $capitulo->secciones)),
            ])
            ->unique()
            ->values()
            ->all();

        $this->actingAs($this->usuarioCon($permisos));

        $this->get('/guia')->assertOk()->assertSee('Volver al sistema');

        $guia->capitulos()->each(function (Capitulo $capitulo): void {
            foreach ($capitulo->secciones as $seccion) {
                $this->get("/guia/capitulos/{$capitulo->slug}/{$seccion->slug}")
                    ->assertOk()
                    ->assertSee($capitulo->titulo)
                    ->assertSee($seccion->titulo);
            }
        });
    }

    public function test_el_panel_admin_enlaza_a_la_guia(): void
    {
        $this->actingAs($this->usuarioCon([]));

        $this->get('/admin')->assertOk()->assertSee('Guía de usuario');
    }

    /**
     * Un permiso de Shield es "Habilidad:Modelo" y corresponde a un método de la policy del modelo.
     */
    private function assertPermisoValido(string $permiso, string $donde): void
    {
        $this->assertMatchesRegularExpression('/^[A-Za-z]+:[A-Za-z]+$/', $permiso, "Permiso mal formado en [{$donde}].");

        [$habilidad, $modelo] = explode(':', $permiso);
        $policy = "App\\Policies\\{$modelo}Policy";

        $this->assertTrue(class_exists($policy), "[{$donde}] usa el permiso [{$permiso}], pero no existe {$policy}.");
        $this->assertTrue(
            method_exists($policy, Str::camel($habilidad)),
            "[{$donde}] usa el permiso [{$permiso}], pero {$policy} no tiene esa habilidad.",
        );
    }

    /**
     * @param  list<string>  $permisos
     */
    private function usuarioCon(array $permisos): User
    {
        $rol = Role::create(['name' => 'rol_'.Str::random(8), 'guard_name' => 'web']);

        foreach ($permisos as $permiso) {
            $rol->givePermissionTo(Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']));
        }

        $usuario = User::factory()->create();
        $usuario->assignRole($rol);

        return $usuario;
    }
}

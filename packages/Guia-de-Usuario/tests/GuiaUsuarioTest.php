<?php

namespace SistemaIcu\Documentacion\Tests;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use SistemaIcu\Documentacion\Contenido\Capitulo;
use SistemaIcu\Documentacion\Contenido\Guia;
use SistemaIcu\Documentacion\Contenido\Pagina;
use SistemaIcu\Documentacion\DocumentacionServiceProvider;
use SistemaIcu\Documentacion\Http\Controllers\DescargarGuiaPdfController;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class GuiaUsuarioTest extends TestCase
{
    use RefreshDatabase;

    private const PERMISO_GUIA = 'View:GuiaUsuario';

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->app->instance(Guia::class, new Guia(__DIR__.'/Fixtures/docs'));
    }

    public function test_sin_sesion_la_guia_manda_al_login_del_panel(): void
    {
        $this->get('/guia')->assertRedirect(route('filament.admin.auth.login'));
        $this->get('/guia/general')->assertRedirect(route('filament.admin.auth.login'));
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

        $this->get('/guia/equipos')->assertNotFound();
        $this->get('/guia/equipos/ver')->assertNotFound();
        $this->get('/guia/no-existe')->assertNotFound();
        $this->get('/guia/general')->assertRedirect('/guia/general/bienvenida');
        $this->get('/guia/general/bienvenida')->assertOk();
    }

    public function test_el_menu_muestra_solo_las_paginas_permitidas(): void
    {
        $this->actingAs($this->usuarioCon(['ViewAny:Equipo']));

        $this->get('/guia/equipos')->assertRedirect('/guia/equipos/ver');
        $this->get('/guia/equipos/ver')
            ->assertOk()
            ->assertSee('Cómo ver el listado de equipos.')
            ->assertDontSee('Registrar equipo');

        $this->get('/guia/equipos/registrar')->assertNotFound();

        $this->actingAs($this->usuarioCon(['ViewAny:Equipo', 'Create:Equipo']));

        $this->get('/guia/equipos/ver')
            ->assertOk()
            ->assertSee('Ver equipos');

        $this->get('/guia/equipos/registrar')
            ->assertOk()
            ->assertSee('Cómo registrar un equipo nuevo.');
    }

    public function test_el_permiso_de_una_pagina_no_alcanza_sin_el_del_capitulo(): void
    {
        $this->actingAs($this->usuarioCon(['Create:Equipo']));

        $this->get('/guia/equipos/registrar')->assertNotFound();
    }

    public function test_los_bloques_destacados_y_el_html_incrustado(): void
    {
        $guia = app(Guia::class);

        $ver = $guia->capitulos()->get('equipos')->paginas[0];
        $html = $ver->html();
        $this->assertStringContainsString('Cómo ver el listado', $html);
        $this->assertStringContainsString('guia-bloque--regla', $html);
        $this->assertStringContainsString('Regla de solo lectura', $html);
        $this->assertSame([
            ['nivel' => 2, 'texto' => 'Solo lectura', 'ancla' => 'solo-lectura'],
        ], $ver->subtitulos());

        $bienvenida = $guia->capitulos()->get('general')->paginas[0];
        $this->assertStringNotContainsString('<script', $bienvenida->html());
        $this->assertStringNotContainsString('javascript:', $bienvenida->html());

        $this->actingAs($this->usuarioCon([]));
        $this->get('/guia/general/bienvenida')->assertOk()->assertDontSee('<script>alert', escape: false);
    }

    public function test_las_capturas_del_texto_apuntan_a_la_ruta_autenticada(): void
    {
        $ver = app(Guia::class)->capitulos()->get('equipos')->paginas[0];

        $this->assertSame(['ver-01.webp'], $ver->imagenes());
        $this->assertStringContainsString('/guia/img/equipos/ver-01.webp', $ver->html());
        $this->assertStringNotContainsString('src="img/', $ver->html());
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

    public function test_anterior_y_siguiente_respetan_los_permisos(): void
    {
        $guia = app(Guia::class);
        $usuario = $this->usuarioCon(['ViewAny:Equipo', 'Create:Equipo']);
        $ver = $guia->capitulos()->get('equipos')->paginas[0];
        $registrar = $guia->capitulos()->get('equipos')->paginas[1];

        $desdeVer = $guia->anteriorYSiguiente($usuario, $ver);
        $this->assertSame('bienvenida', $desdeVer['anterior']['pagina']);
        $this->assertSame('registrar', $desdeVer['siguiente']['pagina']);

        $soloVer = $this->usuarioCon(['ViewAny:Equipo']);
        $desdeVerRestringido = $guia->anteriorYSiguiente($soloVer, $ver);
        $this->assertSame('bienvenida', $desdeVerRestringido['anterior']['pagina']);
        $this->assertNull($desdeVerRestringido['siguiente']);

        $this->assertNull($guia->anteriorYSiguiente($soloVer, $registrar)['anterior']);
    }

    public function test_el_buscador_solo_incluye_lo_visible(): void
    {
        $guia = app(Guia::class);

        $sinEquipos = $guia->buscar($this->usuarioCon([]), 'equipo');
        $this->assertSame([], $sinEquipos);

        $conEquipos = $guia->buscar($this->usuarioCon(['ViewAny:Equipo']), 'listado');
        $this->assertCount(1, $conEquipos);
        $this->assertSame('ver', $conEquipos[0]['pagina']);

        $this->assertSame([], $guia->buscar($this->usuarioCon(['ViewAny:Equipo']), 'registrar'));
    }

    public function test_el_buscador_ignora_acentos_y_no_indexa_sintaxis(): void
    {
        $guia = app(Guia::class);
        $usuario = $this->usuarioCon(['ViewAny:Equipo']);

        $porAcento = $guia->buscar($usuario, 'capitulo');
        $this->assertNotEmpty($porAcento);

        $this->assertSame([], $guia->buscar($usuario, 'webp'));
        $this->assertSame([], $guia->buscar($usuario, 'ab'));
    }

    public function test_la_ruta_de_busqueda_devuelve_json_filtrado(): void
    {
        $this->actingAs($this->usuarioCon([]));

        $this->getJson('/guia/buscar?q=bienvenida')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.pagina', 'bienvenida');

        $this->getJson('/guia/buscar?q=equipo')
            ->assertOk()
            ->assertJsonCount(0);

        $this->getJson('/guia/buscar?q=ab')
            ->assertOk()
            ->assertJsonCount(0);
    }

    public function test_un_marcador_de_diez_dolares_no_se_rompe_en_el_html(): void
    {
        $html = $this->htmlDeFixtureTemporal(
            'dolares',
            "titulo: Precios\n",
            "---\ntitulo: Precios\n---\n\n> [!REGLA]\n> Cuesta \$10 al mes y también \\1 de descuento.\n",
        );

        $this->assertStringContainsString('$10 al mes', $html);
        $this->assertStringContainsString('\\1 de descuento', $html);
        $this->assertStringContainsString('guia-bloque--regla', $html);
    }

    public function test_el_cache_del_markdown_se_invalida_al_cambiar_el_archivo(): void
    {
        $raiz = $this->raizTemporal([
            '01-cache/index.md' => "---\ntitulo: Cache\n---\n",
            '01-cache/01-cache.md' => "---\ntitulo: Cache\n---\n\nTexto original.\n",
        ]);

        try {
            $guia = new Guia($raiz);
            $archivo = $raiz.'/01-cache/01-cache.md';
            $this->assertStringContainsString('Texto original', $guia->capitulos()->get('cache')->paginas[0]->html());

            file_put_contents($archivo, "---\ntitulo: Cache\n---\n\nTexto actualizado.\n");
            touch($archivo, time() + 2);
            clearstatcache(true, $archivo);

            $guia = new Guia($raiz);
            $html = $guia->capitulos()->get('cache')->paginas[0]->html();
            $this->assertStringContainsString('Texto actualizado', $html);
            $this->assertStringNotContainsString('Texto original', $html);
        } finally {
            $this->borrarDirectorio($raiz);
        }
    }

    public function test_un_bloque_indentado_y_crlf_se_renderizan(): void
    {
        $html = $this->htmlDeFixtureTemporal(
            'formato',
            "titulo: Formato\n",
            "---\r\ntitulo: Formato\r\n---\r\n\r\n> [!NOTA]\r\n> Nota al margen.\r\n\r\n- Paso:\r\n  > [!AVISO]\r\n  > Cuidado indentado.\r\n",
        );

        $this->assertStringContainsString('guia-bloque--nota', $html);
        $this->assertStringContainsString('Nota al margen', $html);
        $this->assertStringContainsString('guia-bloque--aviso', $html);
        $this->assertStringContainsString('Cuidado indentado', $html);
        $this->assertStringNotContainsString('[!AVISO]', $html);
    }

    public function test_los_subtitulos_salen_del_html_anclado(): void
    {
        $raiz = $this->raizTemporal([
            '01-subs/index.md' => "---\ntitulo: Subs\n---\n",
            '01-subs/01-subs.md' => "---\ntitulo: Subs\n---\n\n## Repetido\n\n```\n## Dentro del codigo\n```\n\n## Repetido\n",
        ]);

        try {
            $pagina = (new Guia($raiz))->capitulos()->get('subs')->paginas[0];
            $subtitulos = $pagina->subtitulos();
            $html = $pagina->html();

            $this->assertSame([
                ['nivel' => 2, 'texto' => 'Repetido', 'ancla' => 'repetido'],
                ['nivel' => 2, 'texto' => 'Repetido', 'ancla' => 'repetido-2'],
            ], $subtitulos);
            $this->assertStringContainsString('id="repetido"', $html);
            $this->assertStringContainsString('id="repetido-2"', $html);
            $this->assertCount(2, $subtitulos);
        } finally {
            $this->borrarDirectorio($raiz);
        }
    }

    public function test_slugs_duplicados_o_reservados_lanzan_error_claro(): void
    {
        $reservado = $this->raizTemporal([
            '01-pdf/index.md' => "---\ntitulo: Mal\n---\n",
            '01-pdf/01-ok.md' => "---\ntitulo: Ok\n---\n\nHola.\n",
        ]);

        try {
            $this->expectException(\InvalidArgumentException::class);
            $this->expectExceptionMessage('está reservado');
            (new Guia($reservado))->capitulos();
        } finally {
            $this->borrarDirectorio($reservado);
        }
    }

    public function test_slugs_de_pagina_duplicados_lanzan_error_claro(): void
    {
        $raiz = $this->raizTemporal([
            '01-dup/index.md' => "---\ntitulo: Dup\n---\n",
            '01-dup/01-ver.md' => "---\ntitulo: Uno\n---\n\nA.\n",
            '01-dup/05-ver.md' => "---\ntitulo: Dos\n---\n\nB.\n",
        ]);

        try {
            $this->expectException(\InvalidArgumentException::class);
            $this->expectExceptionMessage('slug de página repetido');
            (new Guia($raiz))->capitulos();
        } finally {
            $this->borrarDirectorio($raiz);
        }
    }

    public function test_la_ruta_pdf_no_la_intercepta_ver_pagina(): void
    {
        $this->actingAs($this->usuarioCon([]));

        foreach (['/guia/pdf', '/guia/pdf/general'] as $url) {
            $respuesta = $this->get($url);
            $tipo = (string) $respuesta->headers->get('content-type');
            $esPdf = $respuesta->isRedirect() || str_contains($tipo, 'pdf');

            $this->assertTrue($esPdf, "[{$url}] debería ser el controlador del PDF, no VerPagina (tipo={$tipo}).");
        }

        $this->assertSame(
            DescargarGuiaPdfController::class,
            app('router')->getRoutes()->getByName('filament.guia.pdf')?->getControllerClass(),
        );
    }

    /**
     * @param  array<string, string>  $archivos
     */
    private function raizTemporal(array $archivos): string
    {
        $raiz = sys_get_temp_dir().DIRECTORY_SEPARATOR.'guia-fix-'.uniqid('', true);

        foreach ($archivos as $relativo => $contenido) {
            $ruta = $raiz.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relativo);
            $dir = dirname($ruta);

            if (! is_dir($dir)) {
                mkdir($dir, recursive: true);
            }

            file_put_contents($ruta, $contenido);
        }

        return $raiz;
    }

    private function htmlDeFixtureTemporal(string $slug, string $metaCapitulo, string $pagina): string
    {
        $raiz = $this->raizTemporal([
            "01-{$slug}/index.md" => "---\n{$metaCapitulo}---\n",
            "01-{$slug}/01-{$slug}.md" => $pagina,
        ]);

        try {
            return (new Guia($raiz))->capitulos()->get($slug)->paginas[0]->html();
        } finally {
            $this->borrarDirectorio($raiz);
        }
    }

    private function borrarDirectorio(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        foreach (scandir($dir) ?: [] as $entrada) {
            if ($entrada === '.' || $entrada === '..') {
                continue;
            }

            $ruta = $dir.DIRECTORY_SEPARATOR.$entrada;
            is_dir($ruta) ? $this->borrarDirectorio($ruta) : unlink($ruta);
        }

        rmdir($dir);
    }

    public function test_los_comandos_de_capturas_no_corren_fuera_de_desarrollo(): void
    {
        $this->artisan('guia:capturar')->assertFailed();
        $this->artisan('guia:preparar-demo')->assertFailed();
    }

    public function test_el_reloj_fijo_de_capturas_no_se_activa_fuera_de_la_base_demo(): void
    {
        Carbon::setTestNow();

        putenv('GUIA_FECHA_FIJA=2026-06-15 10:00:00');
        $_ENV['GUIA_FECHA_FIJA'] = '2026-06-15 10:00:00';

        try {
            $proveedor = app()->getProvider(DocumentacionServiceProvider::class);
            $metodo = new \ReflectionMethod($proveedor, 'fijarRelojDeDemostracionSiCorresponde');
            $metodo->invoke($proveedor);

            // La suite usa la base de tests, no guia_demo.
            $this->assertNull(Carbon::getTestNow());
        } finally {
            putenv('GUIA_FECHA_FIJA');
            unset($_ENV['GUIA_FECHA_FIJA']);
            Carbon::setTestNow();
        }
    }

    public function test_los_capitulos_salen_por_orden_del_nombre(): void
    {
        $this->assertSame(['general', 'equipos'], app(Guia::class)->capitulos()->keys()->all());
    }

    public function test_el_contenido_real_declara_permisos_validos_y_tiene_todos_sus_archivos_y_capturas(): void
    {
        $guia = new Guia(DocumentacionServiceProvider::raiz('docs'));
        $capitulos = $guia->capitulos();

        $this->assertNotEmpty($capitulos);

        $capitulos->each(function (Capitulo $capitulo) use ($guia): void {
            $this->assertNotEmpty($capitulo->paginas, "El capítulo [{$capitulo->slug}] no tiene páginas.");

            $slugs = array_map(fn (Pagina $pagina): string => $pagina->slug, $capitulo->paginas);
            $this->assertSame($slugs, array_unique($slugs), "El capítulo [{$capitulo->slug}] repite páginas.");

            foreach ($capitulo->permisos as $permiso) {
                $this->assertPermisoValido($permiso, $capitulo->slug);
            }

            if (filled($capitulo->icono) && is_string($capitulo->icono)) {
                try {
                    svg($capitulo->icono);
                } catch (\Throwable $excepcion) {
                    $this->fail("[{$capitulo->slug}] declara icono [{$capitulo->icono}] inválido: {$excepcion->getMessage()}");
                }
            }

            foreach ($capitulo->paginas as $pagina) {
                $this->assertTrue($pagina->existe(), "Falta el archivo de [{$capitulo->slug}/{$pagina->slug}].");
                $this->assertNotSame('', trim($pagina->markdown()), "[{$capitulo->slug}/{$pagina->slug}] está vacío.");
                $this->assertStringNotContainsString('[!', $pagina->html(), "[{$capitulo->slug}/{$pagina->slug}] dejó un marcador de bloque sin convertir.");

                foreach ($pagina->permisos as $permiso) {
                    $this->assertPermisoValido($permiso, "{$capitulo->slug}/{$pagina->slug}");
                }
            }

            $citadas = array_merge(...array_map(fn (Pagina $pagina): array => $pagina->imagenes(), $capitulo->paginas));
            $enDisco = $guia->imagenesEnDisco($capitulo->slug);

            $this->assertSame([], array_values(array_diff($citadas, $enDisco)), "[{$capitulo->slug}] cita capturas que no existen: corre guia:capturar.");
            $this->assertSame([], array_values(array_diff($enDisco, $citadas)), "[{$capitulo->slug}] tiene capturas que ninguna página usa.");
        });
    }

    public function test_todas_las_paginas_reales_cargan_para_quien_tiene_sus_permisos(): void
    {
        $guia = new Guia(DocumentacionServiceProvider::raiz('docs'));
        $this->app->instance(Guia::class, $guia);

        $permisos = $guia->capitulos()
            ->flatMap(fn (Capitulo $capitulo): array => [
                ...$capitulo->permisos,
                ...array_merge(...array_map(fn (Pagina $pagina): array => $pagina->permisos, $capitulo->paginas)),
            ])
            ->unique()
            ->values()
            ->all();

        $this->actingAs($this->usuarioCon($permisos));

        $this->get('/guia')->assertOk()->assertSee('Volver al sistema');

        $guia->capitulos()->each(function (Capitulo $capitulo): void {
            foreach ($capitulo->paginas as $pagina) {
                $this->get("/guia/{$capitulo->slug}/{$pagina->slug}")
                    ->assertOk()
                    ->assertSee($capitulo->titulo)
                    ->assertSee($pagina->titulo);
            }
        });
    }

    public function test_el_panel_admin_enlaza_a_la_guia(): void
    {
        $this->actingAs($this->usuarioCon([]));

        $this->get('/admin')->assertOk()->assertSee('Guía de usuario');
    }

    public function test_sin_el_permiso_de_la_guia_no_hay_enlace_ni_acceso(): void
    {
        $rol = Role::create(['name' => 'rol_'.Str::random(8), 'guard_name' => 'web']);
        $usuario = User::factory()->create();
        $usuario->assignRole($rol);

        $this->actingAs($usuario);

        $this->get('/admin')->assertOk()->assertDontSee('Guía de usuario');
        $this->get('/guia')->assertForbidden();
    }

    /**
     * Un permiso de Shield es "Habilidad:Modelo" y corresponde a un método de la policy del
     * modelo. También valen los personalizados (`custom_permissions` de Shield) y los de
     * páginas con HasPageShield (`View:<Página>`), que no tienen policy.
     */
    private function assertPermisoValido(string $permiso, string $donde): void
    {
        $this->assertMatchesRegularExpression('/^[A-Za-z]+:[A-Za-z0-9]+$/', $permiso, "Permiso mal formado en [{$donde}].");

        [$habilidad, $modelo] = explode(':', $permiso);

        if (in_array($permiso, $this->permisosPersonalizados(), true) || $this->esPermisoDePagina($habilidad, $modelo)) {
            return;
        }

        $policy = "App\\Policies\\{$modelo}Policy";

        $this->assertTrue(class_exists($policy), "[{$donde}] usa el permiso [{$permiso}], pero no existe {$policy}.");
        $this->assertTrue(
            method_exists($policy, Str::camel($habilidad)),
            "[{$donde}] usa el permiso [{$permiso}], pero {$policy} no tiene esa habilidad.",
        );
    }

    /**
     * Permisos de `custom_permissions`. El fork de Shield los agrupa
     * (`'Grupo' => ['permissions' => ['Permiso' => 'Etiqueta']]`); también se acepta
     * el formato plano del Shield original (`'Permiso' => 'Etiqueta'`).
     *
     * @return list<string>
     */
    private function permisosPersonalizados(): array
    {
        $permisos = [];

        foreach ((array) config('filament-shield.custom_permissions') as $clave => $valor) {
            if (is_array($valor) && array_key_exists('permissions', $valor)) {
                array_push($permisos, ...array_keys((array) $valor['permissions']));

                continue;
            }

            $permisos[] = is_int($clave) ? (string) $valor : (string) $clave;
        }

        return $permisos;
    }

    /**
     * `View:<Página>` de una página del panel admin protegida con HasPageShield.
     */
    private function esPermisoDePagina(string $habilidad, string $pagina): bool
    {
        if ($habilidad !== 'View') {
            return false;
        }

        foreach (Filament::getPanel('admin')->getPages() as $clase) {
            if (class_basename($clase) === $pagina && $this->usaHasPageShield($clase)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Acepta el trait de Shield original y el del fork (capitalsafi/filament-shield):
     * los dos se llaman HasPageShield y protegen la página con `View:<Página>`.
     */
    private function usaHasPageShield(string $clase): bool
    {
        foreach (class_uses_recursive($clase) as $trait) {
            if (class_basename($trait) === 'HasPageShield') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $permisos
     */
    private function usuarioCon(array $permisos): User
    {
        $rol = Role::create(['name' => 'rol_'.Str::random(8), 'guard_name' => 'web']);

        // Abrir la guía exige su permiso (lo define el sistema anfitrión).
        foreach ([...$permisos, self::PERMISO_GUIA] as $permiso) {
            $rol->givePermissionTo(Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']));
        }

        $usuario = User::factory()->create();
        $usuario->assignRole($rol);

        return $usuario;
    }
}

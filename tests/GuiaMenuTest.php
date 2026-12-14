<?php

namespace SistemaIcu\Documentacion\Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use SistemaIcu\Documentacion\Contenido\Guia;
use SistemaIcu\Documentacion\Contenido\Menu;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class GuiaMenuTest extends TestCase
{
    use RefreshDatabase;

    private const PERMISO_GUIA = 'View:GuiaUsuario';

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->app->instance(Guia::class, new Guia(__DIR__.'/Fixtures/docs'));
    }

    public function test_el_menu_solo_trae_lo_que_el_usuario_puede_ver(): void
    {
        $menu = app(Menu::class);

        $soloGeneral = $menu->para($this->usuarioCon([]));
        $this->assertSame(['General'], array_column($soloGeneral, 'etiqueta'));

        $conEquipos = $menu->para($this->usuarioCon(['ViewAny:Equipo']));
        $this->assertSame(['General', 'Equipos'], array_column($conEquipos, 'etiqueta'));
        $this->assertSame(['ver'], array_column($conEquipos[1]['capitulos'][0]['paginas'], 'slug'));

        $conRegistrar = $menu->para($this->usuarioCon(['ViewAny:Equipo', 'Create:Equipo']));
        $this->assertSame(['ver', 'registrar'], array_column($conRegistrar[1]['capitulos'][0]['paginas'], 'slug'));
    }

    public function test_todos_los_capitulos_siguen_el_mismo_patron(): void
    {
        $grupos = app(Menu::class)->para($this->usuarioCon(['ViewAny:Equipo', 'Create:Equipo']));

        foreach ($grupos as $grupo) {
            $this->assertNotSame('', $grupo['etiqueta']);

            foreach ($grupo['capitulos'] as $capitulo) {
                $this->assertNotSame('', $capitulo['icono'], "El capítulo [{$capitulo['slug']}] debe tener icono.");
                $this->assertNotEmpty($capitulo['paginas'], "El capítulo [{$capitulo['slug']}] debe listar sus páginas.");
            }
        }

        // Un capítulo sin grupo ni icono (general) recibe los de por defecto.
        $this->assertSame(Menu::GRUPO_POR_DEFECTO, $grupos[0]['etiqueta']);
        $this->assertSame(Menu::ICONO_POR_DEFECTO, $grupos[0]['capitulos'][0]['icono']);
    }

    public function test_la_pantalla_pinta_el_menu_propio_con_el_capitulo_abierto_desplegado(): void
    {
        $this->actingAs($this->usuarioCon(['ViewAny:Equipo', 'Create:Equipo']));

        $respuesta = $this->get('/guia/equipos/registrar')->assertOk();

        $respuesta
            ->assertSee('guia-menu', escape: false)
            ->assertSee('guia-menu__capitulo-btn', escape: false)
            ->assertSee('Capítulo de equipos')
            ->assertSee('Registrar equipo')
            ->assertSee('Volver al sistema')
            ->assertSee('/guia/equipos/ver', escape: false);

        // Solo las páginas de los capítulos cerrados van ocultas de entrada.
        $this->assertSame(1, substr_count($respuesta->getContent(), 'data-guia-plegado'));
    }

    public function test_el_menu_no_muestra_capitulos_sin_permiso(): void
    {
        $this->actingAs($this->usuarioCon([]));

        $this->get('/guia')
            ->assertOk()
            ->assertSee('guia-menu', escape: false)
            ->assertSee('Capítulo general')
            ->assertDontSee('Capítulo de equipos')
            ->assertDontSee('/guia/equipos', escape: false);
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

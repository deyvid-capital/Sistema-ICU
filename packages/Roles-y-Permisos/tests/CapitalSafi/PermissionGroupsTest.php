<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\CapitalSafi;

use CapitalSafi\Shield\Facades\FilamentShield;
use CapitalSafi\Shield\Resources\Roles\Pages\CreateRole;
use CapitalSafi\Shield\Resources\Roles\Pages\EditRole;
use CapitalSafi\Shield\Resources\Roles\RoleResource;
use CapitalSafi\Shield\Support\CustomPermissionGroups;
use CapitalSafi\Shield\Support\PermissionCatalog;
use CapitalSafi\Shield\Tests\Fixtures\Models\User;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Clusters\Inventario\Resources\EquipoResource;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\SafiPanelProvider;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Widgets\HijoWidget;
use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Widgets\PadreWidget;
use CapitalSafi\Shield\Tests\TestCase;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Arr;
use InvalidArgumentException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionGroupsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // El panel de prueba se arma antes de que Shield registre sus
        // traducciones y el traductor guarda el grupo vacío: se descarta.
        app('translator')->setLoaded([]);
        app()->setLocale('es');

        config()->set('filament-shield.resources.subject', 'class');
        config()->set('filament-shield.resources.exclude', [RoleResource::class]);
        config()->set('filament-shield.shield_resource.show_model_path', false);
        config()->set('filament-shield.custom_permissions', [
            'Export:Report' => 'Exportar informes',
            'Firmas' => [
                'UploadSigned:Pdf' => 'Subir PDF firmado a mano',
            ],
            'Cargadores' => [
                'entity' => EquipoResource::class,
                'description' => 'Desde la pestaña Cargadores.',
                'permissions' => [
                    'Create:Cargador' => 'Registrar cargadores',
                ],
            ],
        ]);

        Filament::setCurrentPanel(Filament::getPanel('safi'));

        $this->actingAs(User::factory()->create());
    }

    #[Test]
    public function las_secciones_siguen_el_orden_en_que_el_usuario_las_ve(): void
    {
        $this->assertSame([
            'Menú lateral',
            'Operación',
            'Inventario',
            'Menú de usuario',
            'Configuraciones',
            'Otras pantallas',
            'Widgets',
            'Permisos adicionales',
        ], array_column($this->catalog()->sections(), 'heading'));
    }

    #[Test]
    public function cada_seccion_dice_donde_esta(): void
    {
        $sections = $this->sectionsByHeading();

        $this->assertSame('Menú lateral › Operación', $sections['Operación']['description']);
        $this->assertSame('Menú lateral › Operación › Inventario', $sections['Inventario']['description']);
        $this->assertSame('Menú de usuario › Configuraciones', $sections['Configuraciones']['description']);
    }

    #[Test]
    public function un_cluster_ordena_sus_filas_como_su_submenu(): void
    {
        $rows = $this->sectionsByHeading()['Inventario']['rows'];

        // Equipos, su grupo de permisos y su pantalla oculta juntos; luego el
        // permiso del propio cluster («Páginas») y sus widgets; el subgrupo
        // «Catálogos» de la sub-navegación al final.
        $this->assertSame(
            ['Equipos', 'Cargadores', 'PDF de equipos', 'Páginas', 'Widgets', 'Marcas'],
            array_column($rows, 'label'),
        );
        $this->assertStringContainsString('Se usa desde Equipos', (string) $rows[2]['description']);
        $this->assertSame(['View:InventarioCluster'], array_keys($rows[3]['options']));
        $this->assertStringContainsString('Catálogos', (string) $rows[5]['description']);
    }

    #[Test]
    public function el_menu_de_usuario_se_detecta_por_la_url(): void
    {
        $sections = $this->sectionsByHeading();

        $this->assertSame(['Bitácora'], array_column($sections['Menú de usuario']['rows'], 'label'));
        // La fila se llama como la opción del menú; la sección ya dice dónde está.
        $this->assertNull($sections['Menú de usuario']['rows'][0]['description']);

        // La página Correo vive en el cluster oculto Ajustes, que se abre desde
        // «Configuraciones».
        $this->assertSame(['Páginas'], array_column($sections['Configuraciones']['rows'], 'label'));
    }

    #[Test]
    public function los_widgets_van_con_su_cluster_o_con_el_escritorio(): void
    {
        $sections = $this->sectionsByHeading();

        $escritorio = collect($sections['Menú lateral']['rows'])->firstWhere('type', PermissionCatalog::TYPE_WIDGETS);
        $this->assertSame('Se muestran en Inicio', $escritorio['description']);
        $this->assertSame(['View:ResumenWidget'], array_keys($escritorio['options']));

        $inventario = collect($sections['Inventario']['rows'])->firstWhere('type', PermissionCatalog::TYPE_WIDGETS);
        $this->assertSame(['View:StockWidget'], array_keys($inventario['options']));

        $this->assertEqualsCanonicalizing(
            ['View:SueltoWidget', 'View:PadreWidget', 'View:HijoWidget'],
            array_keys($sections['Widgets']['rows'][0]['options']),
        );
    }

    #[Test]
    public function los_permisos_personalizados_se_agrupan_y_conservan_su_etiqueta(): void
    {
        $rows = collect($this->sectionsByHeading()['Permisos adicionales']['rows'])->keyBy('label');

        $this->assertSame(['Firmas', 'Otros permisos'], $rows->keys()->all());
        $this->assertSame(['UploadSigned:Pdf' => 'Subir PDF firmado a mano'], $rows['Firmas']['options']);
        $this->assertSame(['Export:Report' => 'Exportar informes'], $rows['Otros permisos']['options']);

        $cargadores = collect($this->sectionsByHeading()['Inventario']['rows'])->firstWhere('label', 'Cargadores');
        $this->assertSame('Desde la pestaña Cargadores. · Pertenece a Equipos', $cargadores['description']);
    }

    #[Test]
    public function el_resto_de_shield_sigue_viendo_la_lista_plana(): void
    {
        $this->assertEqualsCanonicalizing(
            ['Export:Report', 'UploadSigned:Pdf', 'Create:Cargador'],
            array_keys(FilamentShield::getCustomPermissions()),
        );
        $this->assertContains('Create:Cargador', FilamentShield::getEntitiesPermissions());
    }

    #[Test]
    public function un_grupo_mal_escrito_avisa(): void
    {
        $this->expectException(InvalidArgumentException::class);

        CustomPermissionGroups::fromConfig(['Grupo' => ['permissions' => 'no es un arreglo']]);
    }

    #[Test]
    public function el_guardado_solo_acepta_permisos_del_catalogo(): void
    {
        $catalog = $this->catalog();
        $field = array_key_first($catalog->fields());
        $valid = $catalog->fields()[$field][0];

        $names = $catalog->permissionNamesFromState([
            $field => [$valid, 'Inyectado:Desde-El-Navegador'],
            'campo_que_no_existe' => ['Otro:Inyectado'],
            'shield_search' => 'texto',
            'name' => 'rol',
        ]);

        $this->assertSame([$valid], $names->all());
    }

    #[Test]
    public function el_formulario_agrupado_guarda_y_conserva_lo_que_un_filtro_oculta(): void
    {
        $role = Role::create(['name' => 'operador', 'guard_name' => 'web']);
        $catalog = $this->catalog();
        $fields = $catalog->fields();

        $todos = collect($fields)->flatten()->unique()->values()->all();

        Livewire::test(EditRole::class, ['record' => $role->getKey()])
            ->set('data', [
                ...collect($fields)->all(),
                'name' => 'operador',
                'guard_name' => 'web',
            ])
            ->set('data.' . RoleResource::FILTER_SEARCH, 'texto que no coincide con nada')
            ->set('data.campo_inyectado', ['Inyectado:Algo'])
            ->call('save')
            ->assertHasNoErrors();

        $guardados = $role->fresh()->permissions->pluck('name')->all();

        $this->assertEqualsCanonicalizing($todos, $guardados);
        $this->assertFalse(Permission::query()->where('name', 'Inyectado:Algo')->exists());
    }

    #[Test]
    public function la_edicion_hidrata_con_los_permisos_del_rol(): void
    {
        $catalog = $this->catalog();
        [$field, $permissions] = [array_key_first($catalog->fields()), Arr::first($catalog->fields())];

        $role = Role::create(['name' => 'lector', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::create(['name' => $permissions[0], 'guard_name' => 'web']));

        Livewire::test(EditRole::class, ['record' => $role->getKey()])
            ->assertSet('data.' . $field, [$permissions[0]]);
    }

    #[Test]
    public function crear_un_rol_guarda_sus_permisos(): void
    {
        Livewire::test(CreateRole::class)
            ->set('data.name', 'nuevo')
            ->set('data.guard_name', 'web')
            ->set('data.custom__custom-firmas', ['UploadSigned:Pdf'])
            ->call('create')
            ->assertHasNoErrors();

        $this->assertSame(['UploadSigned:Pdf'], Role::findByName('nuevo', 'web')->permissions->pluck('name')->all());
    }

    #[Test]
    public function marcar_una_seccion_solo_marca_esa_seccion(): void
    {
        $role = Role::create(['name' => 'parcial', 'guard_name' => 'web']);
        $sections = $this->catalog()->sections();
        $inventario = collect($sections)->firstWhere('heading', 'Inventario');
        $otra = collect($sections)->firstWhere('heading', 'Operación');
        $key = substr(md5($inventario['key']), 0, 12);

        $component = Livewire::test(EditRole::class, ['record' => $role->getKey()])
            ->callAction(TestAction::make('shieldSelectSection' . $key)->schemaComponent("shield-grouped-permissions.shield-section-{$key}.shield-section-actions-{$key}"));

        foreach ($inventario['rows'] as $row) {
            $component->assertSet('data.' . $row['field'], array_keys($row['options']));
        }

        $component->assertSet('data.' . $otra['rows'][0]['field'], []);
    }

    #[Test]
    public function buscar_el_nombre_de_una_seccion_encuentra_sus_filas(): void
    {
        $catalog = $this->catalog();
        $marcas = collect($this->sectionsByHeading()['Inventario']['rows'])->firstWhere('label', 'Marcas');

        $this->assertTrue($catalog->rowMatches($marcas, 'inventario', null, null));
        $this->assertTrue($catalog->rowMatches($marcas, 'CATALOGOS', null, null));
        $this->assertFalse($catalog->rowMatches($marcas, 'proveedores', null, null));
    }

    #[Test]
    public function un_widget_hijo_comprueba_su_propio_permiso_y_no_el_del_padre(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::create(['name' => 'View:HijoWidget', 'guard_name' => 'web']));
        Permission::create(['name' => 'View:PadreWidget', 'guard_name' => 'web']);
        $this->actingAs($user);

        // El padre se consulta primero: antes, el hijo heredaba su clave.
        $this->assertFalse(PadreWidget::canView());
        $this->assertTrue(HijoWidget::canView());
    }

    /**
     * El panel se registra antes de que arranque la aplicación, como en una app
     * real: así existen sus rutas y se pueden comparar las URL del menú.
     */
    protected function getPackageProviders($app)
    {
        return [...parent::getPackageProviders($app), SafiPanelProvider::class];
    }

    private function catalog(): PermissionCatalog
    {
        $this->app->forgetInstance(PermissionCatalog::class);

        return app(PermissionCatalog::class);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function sectionsByHeading(): array
    {
        return collect($this->catalog()->sections())->keyBy('heading')->all();
    }
}

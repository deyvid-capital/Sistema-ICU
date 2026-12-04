<?php

namespace Tests\Feature\Filament;

use App\Models\User;
use CapitalSafi\Shield\Facades\FilamentShield;
use CapitalSafi\Shield\Resources\Roles\Pages\CreateRole;
use CapitalSafi\Shield\Resources\Roles\Pages\EditRole;
use CapitalSafi\Shield\Resources\Roles\RoleResource;
use CapitalSafi\Shield\Support\PermissionCatalog;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionsFormTest extends TestCase
{
    use RefreshDatabase;

    private Role $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('shield:generate', [
            '--all' => true,
            '--panel' => 'admin',
            '--option' => 'permissions',
            '--ignore-existing-policies' => true,
        ]);

        $this->superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $this->superAdmin->syncPermissions(Permission::query()->get());

        $admin = User::factory()->create();
        $admin->assignRole($this->superAdmin);

        $this->actingAs($admin);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();

        app()->forgetInstance(PermissionCatalog::class);
    }

    private function catalogo(): PermissionCatalog
    {
        return app(PermissionCatalog::class);
    }

    /**
     * Filas de tipo recurso del catálogo, con su sección.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function filasDeRecursos(): Collection
    {
        return collect($this->catalogo()->sections())
            ->flatMap(fn (array $seccion): array => array_map(
                fn (array $fila): array => [...$fila, 'seccion' => $seccion['heading']],
                $seccion['rows'],
            ))
            ->where('type', PermissionCatalog::TYPE_RESOURCE)
            ->values();
    }

    public function test_no_se_generan_permisos_replicate_ni_reorder(): void
    {
        $permisos = collect(FilamentShield::getEntitiesPermissions());

        $this->assertNotEmpty($permisos);
        $this->assertEmpty($permisos->filter(fn (string $p): bool => str_starts_with($p, 'Replicate:')));
        $this->assertEmpty($permisos->filter(fn (string $p): bool => str_starts_with($p, 'Reorder:')));
        $this->assertSame(0, Permission::query()
            ->where('name', 'like', 'Replicate:%')
            ->orWhere('name', 'like', 'Reorder:%')
            ->count());
    }

    public function test_las_policies_no_declaran_replicate_ni_reorder(): void
    {
        foreach (glob(app_path('Policies/*.php')) as $policy) {
            $contenido = file_get_contents($policy);

            $this->assertStringNotContainsString('function replicate', $contenido, basename($policy));
            $this->assertStringNotContainsString('function reorder', $contenido, basename($policy));
        }
    }

    public function test_la_pagina_de_edicion_renderiza_con_todos_los_permisos(): void
    {
        $this->get(RoleResource::getUrl('edit', ['record' => $this->superAdmin]))
            ->assertSuccessful()
            ->assertSee('Ubicación')
            ->assertSee('Menú de usuario › Configuraciones');

        // La vista de solo lectura hidrata con la operación `view`.
        $this->get(RoleResource::getUrl('view', ['record' => $this->superAdmin]))
            ->assertSuccessful();

        $this->get(RoleResource::getUrl('index'))->assertSuccessful();
    }

    public function test_los_permisos_se_agrupan_donde_el_usuario_los_ve(): void
    {
        $secciones = collect($this->catalogo()->sections())->keyBy('heading');

        // Configuración no está en el menú lateral: se abre desde el menú de usuario.
        $this->assertSame('Menú de usuario › Configuraciones', $secciones['Configuraciones']['description']);
        $this->assertSame('Menú lateral › Equipos › Asignación', $secciones['Asignación']['description']);

        // Roles y Registro de actividad están en el menú de usuario, con su nombre del menú.
        $this->assertContains('Roles y permisos', array_column($secciones['Menú de usuario']['rows'], 'label'));

        // Los PDF de equipo no tienen menú: van junto a las entregas de equipo.
        $pdf = collect($secciones['Asignación']['rows'])->first(fn (array $fila): bool => str_contains((string) $fila['description'], 'Se usa desde'));
        $this->assertNotNull($pdf);

        // Los permisos personalizados de Cargos van con Áreas, en Usuarios.
        $cargos = collect($secciones['Usuarios']['rows'])->firstWhere('label', 'Cargos');
        $this->assertSame(PermissionCatalog::TYPE_CUSTOM, $cargos['type']);
        $this->assertArrayHasKey('Create:Cargo', $cargos['options']);
    }

    public function test_todos_los_permisos_generados_estan_en_el_formulario(): void
    {
        $enFormulario = collect($this->catalogo()->fields())->flatten()->unique();

        $this->assertEmpty(
            collect(FilamentShield::getEntitiesPermissions())->diff($enFormulario)->values()->all(),
            'Hay permisos de Shield que no aparecen en ninguna sección.',
        );
    }

    public function test_hidratar_el_formulario_no_hace_una_query_por_permiso(): void
    {
        $total = $this->superAdmin->permissions()->count();
        $this->assertGreaterThan(400, $total, 'El rol de prueba debe tener todos los permisos.');

        DB::flushQueryLog();
        DB::enableQueryLog();

        Livewire::test(EditRole::class, ['record' => $this->superAdmin->getKey()])
            ->assertFormFieldExists('name');

        $queries = count(DB::getRawQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan(50, $queries, "Montar el formulario hizo {$queries} queries para {$total} permisos.");
    }

    public function test_guardar_no_escala_las_queries_con_el_numero_de_permisos(): void
    {
        $total = $this->superAdmin->permissions()->count();

        $componente = Livewire::test(EditRole::class, ['record' => $this->superAdmin->getKey()]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $componente->call('save')->assertHasNoFormErrors();

        $queries = count(DB::getRawQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan(100, $queries, "Guardar hizo {$queries} queries para {$total} permisos.");
        $this->assertSame($total, $this->superAdmin->fresh()->permissions()->count());
    }

    public function test_guardar_con_un_filtro_activo_conserva_los_permisos_ocultos(): void
    {
        $antes = $this->superAdmin->permissions()->pluck('name')->sort()->values();

        Livewire::test(EditRole::class, ['record' => $this->superAdmin->getKey()])
            ->fillForm([
                RoleResource::FILTER_SEARCH => 'celular',
                RoleResource::FILTER_SECTION => array_key_first($this->catalogo()->sections()),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $despues = $this->superAdmin->fresh()->permissions()->pluck('name')->sort()->values();

        $this->assertSame($antes->all(), $despues->all());
    }

    public function test_guardar_ignora_permisos_inyectados_desde_el_navegador(): void
    {
        $rol = Role::create(['name' => 'inyectado', 'guard_name' => 'web']);

        Livewire::test(EditRole::class, ['record' => $rol->getKey()])
            ->set('data.campo_inventado', ['Inventado:Permiso'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(0, $rol->fresh()->permissions()->count());
        $this->assertFalse(Permission::query()->where('name', 'Inventado:Permiso')->exists());
    }

    public function test_el_filtro_de_busqueda_oculta_los_recursos_que_no_coinciden(): void
    {
        $celular = $this->filasDeRecursos()->first(fn (array $fila): bool => str_contains($fila['haystack'], 'celular'));
        $otro = $this->filasDeRecursos()->first(fn (array $fila): bool => ! str_contains($fila['haystack'], 'celular'));

        $this->assertNotNull($celular);
        $this->assertNotNull($otro);

        $componente = Livewire::test(EditRole::class, ['record' => $this->superAdmin->getKey()])
            ->fillForm([RoleResource::FILTER_SEARCH => 'CELULAR']);

        $visibles = $this->camposVisibles($componente);

        $this->assertContains($celular['field'], $visibles);
        $this->assertNotContains($otro['field'], $visibles);
    }

    public function test_la_busqueda_no_distingue_tildes(): void
    {
        $componente = Livewire::test(EditRole::class, ['record' => $this->superAdmin->getKey()])
            ->fillForm([RoleResource::FILTER_SEARCH => 'configuracion']);

        $this->assertNotEmpty($this->camposVisibles($componente));
    }

    public function test_el_filtro_de_ubicacion_muestra_solo_esa_seccion(): void
    {
        $secciones = $this->catalogo()->sections();
        $clave = collect($secciones)->firstWhere('heading', 'Asignación')['key'];
        $esperados = array_column($secciones[$clave]['rows'], 'field');

        $componente = Livewire::test(EditRole::class, ['record' => $this->superAdmin->getKey()])
            ->fillForm([RoleResource::FILTER_SECTION => $clave]);

        $this->assertEqualsCanonicalizing($esperados, $this->camposVisibles($componente));
    }

    public function test_el_filtro_de_estado_separa_los_recursos_con_y_sin_permisos(): void
    {
        $filas = $this->filasDeRecursos();
        $conPermisos = $filas->first();
        $sinPermisos = $filas->last();

        $rol = Role::create(['name' => 'parcial', 'guard_name' => 'web']);
        $rol->syncPermissions(array_keys($conPermisos['options']));

        $componente = Livewire::test(EditRole::class, ['record' => $rol->getKey()])
            ->fillForm([RoleResource::FILTER_ESTADO => 'con_permisos']);

        $visibles = $this->camposVisibles($componente);
        $this->assertContains($conPermisos['field'], $visibles);
        $this->assertNotContains($sinPermisos['field'], $visibles);

        $visibles = $this->camposVisibles(
            $componente->fillForm([RoleResource::FILTER_ESTADO => 'sin_permisos'])
        );
        $this->assertNotContains($conPermisos['field'], $visibles);
        $this->assertContains($sinPermisos['field'], $visibles);
    }

    public function test_marcar_y_quitar_todo_actualizan_el_estado_del_formulario(): void
    {
        $rol = Role::create(['name' => 'vacio', 'guard_name' => 'web']);
        $campo = array_key_first($this->catalogo()->fields());
        $esperado = $this->catalogo()->fields()[$campo];

        Livewire::test(EditRole::class, ['record' => $rol->getKey()])
            ->callAction(TestAction::make('shieldSelectAll')->schemaComponent('shield-grouped-permissions.shield-toolbar.shield-toolbar-actions'))
            ->assertFormSet([$campo => $esperado])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(
            collect($this->catalogo()->fields())->flatten()->unique()->count(),
            $rol->fresh()->permissions()->count(),
        );

        Livewire::test(EditRole::class, ['record' => $rol->getKey()])
            ->callAction(TestAction::make('shieldDeselectAll')->schemaComponent('shield-grouped-permissions.shield-toolbar.shield-toolbar-actions'))
            ->assertFormSet([$campo => []])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(0, $rol->fresh()->permissions()->count());
    }

    public function test_crear_un_rol_persiste_solo_los_permisos_marcados(): void
    {
        $fila = $this->filasDeRecursos()->first();
        $permisos = array_slice(array_keys($fila['options']), 0, 3);

        Livewire::test(CreateRole::class)
            ->fillForm([
                'name' => 'soporte',
                'guard_name' => 'web',
                $fila['field'] => $permisos,
                RoleResource::FILTER_SEARCH => 'texto que no debe guardarse',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $rol = Role::query()->where('name', 'soporte')->sole();

        sort($permisos);

        $this->assertSame($permisos, $rol->permissions->pluck('name')->sort()->values()->all());
    }

    /**
     * Nombres de los CheckboxList que el formulario está renderizando ahora
     * mismo. Los ocultos por los filtros no aparecen.
     *
     * @return array<int, string>
     */
    private function camposVisibles(mixed $componente): array
    {
        return collect($componente->instance()->getSchema('form')->getFlatComponents(withHidden: false))
            ->filter(fn (mixed $component): bool => $component instanceof CheckboxList)
            ->map(fn (CheckboxList $component): string => $component->getName())
            ->values()
            ->all();
    }

    public function test_el_recurso_de_roles_es_el_del_paquete(): void
    {
        $registrados = collect(Filament::getPanel('admin')->getResources())
            ->filter(fn (string $resource): bool => str_contains($resource, 'RoleResource'))
            ->values();

        $this->assertSame([RoleResource::class], $registrados->all());
        $this->assertSame('shield/roles', RoleResource::getSlug());
    }
}

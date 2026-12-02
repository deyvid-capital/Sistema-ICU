<?php

namespace Tests\Feature\Filament;

use App\Filament\Clusters\Informes\Tablas\PersonalTabla;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Area;
use App\Models\Cargo;
use App\Models\Movimiento;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * La antigua exportación «Lista usuarios» (UserExporter) se mudó al Centro de
 * Informes como InformePersonal. Estas pruebas conservan sus reglas: solo Alta
 * vigente y las mismas columnas de datos.
 */
class UserExporterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $rol = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $rol->givePermissionTo(Permission::firstOrCreate(['name' => 'View:InformePersonal', 'guard_name' => 'web']));

        $admin = User::factory()->create();
        $admin->assignRole($rol);

        $this->actingAs($admin);
    }

    public function test_solo_exporta_usuarios_con_ultima_alta_vigente(): void
    {
        $area = Area::factory()->create(['area' => 'Tecnología']);
        $cargo = Cargo::factory()->create([
            'area_id' => $area->id_area,
            'cargo' => 'Analista',
        ]);

        $activo = User::factory()->create([
            'nombres' => 'Juan',
            'apellidos' => 'Activo',
            'name' => 'Juan Activo',
            'email' => 'juan.activo@capitalsafi.com',
            'telefono' => '+591 70000001',
            'id_area' => $area->id_area,
            'id_cargo' => $cargo->id_cargo,
        ]);

        Movimiento::factory()->alta()->create([
            'usuario_id' => $activo->id,
            'cargo_id' => $cargo->id_cargo,
            'fecha' => '2026-01-10',
        ]);

        $dadoDeBaja = User::factory()->create([
            'nombres' => 'Pedro',
            'apellidos' => 'Baja',
            'name' => 'Pedro Baja',
            'email' => 'pedro.baja@capitalsafi.com',
            'id_area' => $area->id_area,
            'id_cargo' => $cargo->id_cargo,
        ]);

        Movimiento::factory()->alta()->create([
            'usuario_id' => $dadoDeBaja->id,
            'cargo_id' => $cargo->id_cargo,
            'fecha' => '2026-01-05',
        ]);

        Movimiento::factory()->baja()->create([
            'usuario_id' => $dadoDeBaja->id,
            'cargo_id' => $cargo->id_cargo,
            'fecha' => '2026-02-01',
        ]);

        $sinMovimiento = User::factory()->create([
            'nombres' => 'Sin',
            'apellidos' => 'Movimiento',
            'name' => 'Sin Movimiento',
            'email' => 'sin.movimiento@capitalsafi.com',
            'id_area' => $area->id_area,
            'id_cargo' => $cargo->id_cargo,
        ]);

        Livewire::test(PersonalTabla::class)
            ->assertCanSeeTableRecords([$activo])
            ->assertCanNotSeeTableRecords([$dadoDeBaja, $sinMovimiento]);
    }

    public function test_conserva_las_columnas_de_la_lista_de_usuarios(): void
    {
        $etiquetas = array_map(
            fn ($columna): string => $columna->etiqueta,
            Livewire::test(PersonalTabla::class)->instance()->columnas(),
        );

        foreach (['Nombre completo', 'Área', 'Cargo', 'Correo', 'Celular'] as $columna) {
            $this->assertContains($columna, $etiquetas);
        }
    }

    public function test_la_tabla_de_usuarios_ya_no_tiene_la_accion_lista_usuarios(): void
    {
        Gate::before(fn () => true);

        Livewire::test(ListUsers::class)
            ->assertActionDoesNotExist(TestAction::make('export')->table());
    }
}

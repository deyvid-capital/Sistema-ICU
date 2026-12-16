<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Cargo;
use App\Models\Movimiento;
use App\Models\User;
use Database\Seeders\MigracionPersonalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * Paso 1 de la migración de datos reales: áreas, cargos, usuarios y movimientos
 * de database/data-originales.
 */
class MigracionPersonalSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_migra_el_personal_con_sus_ids_y_une_las_areas_de_comite(): void
    {
        $this->seed(MigracionPersonalSeeder::class);

        $this->assertSame(13, Area::query()->count());
        $this->assertNull(Area::query()->find(12));
        $this->assertSame('Comité de Auditoría Interna', Area::query()->find(11)?->area);
        $this->assertSame(11, Cargo::query()->find(56)?->area_id);
        $this->assertNull(Cargo::query()->find(36)?->area_id);
        $this->assertSame(3, Cargo::query()->where('cargo', 'Consultor')->count());
        $this->assertSame(78, User::query()->count());
        $this->assertSame(0, User::query()->where('id_area', 12)->count());

        Area::factory()->create();
        $this->assertGreaterThan(14, Area::query()->max('id_area'));
    }

    public function test_arma_el_nombre_con_nombres_y_apellidos(): void
    {
        $this->seed(MigracionPersonalSeeder::class);

        $jorge = User::query()->where('email', 'jorge@capitalsafi.com')->sole();

        $this->assertSame('Jorge Julio Wálter Quintanilla Nielsen', $jorge->name);
        $this->assertSame('Quintanilla Nielsen', $jorge->apellidos);
    }

    public function test_los_movimientos_dejan_a_cada_persona_en_su_estado_actual(): void
    {
        $this->seed(MigracionPersonalSeeder::class);

        $usuarios = User::query()->with('ultimoMovimiento')->get();

        $this->assertSame(39, $usuarios->filter(fn (User $usuario): bool => $usuario->ultimoMovimiento?->tipo === 'Alta')->count());
        $this->assertSame(26, $usuarios->filter(fn (User $usuario): bool => $usuario->ultimoMovimiento?->tipo === 'Baja')->count());
        $this->assertSame(0, $usuarios->filter(fn (User $usuario): bool => $usuario->ultimoMovimiento?->tipo === 'Alta'
            && (int) $usuario->ultimoMovimiento->cargo_id !== (int) $usuario->id_cargo)->count());
    }

    public function test_un_cambio_de_cargo_del_mismo_dia_deja_vigente_el_cargo_nuevo(): void
    {
        $this->seed(MigracionPersonalSeeder::class);

        $wolfram = User::query()->where('email', 'wolfram@capitalsafi.com')->sole();

        $this->assertSame('Alta', $wolfram->ultimoMovimiento->tipo);
        $this->assertSame(31, (int) $wolfram->ultimoMovimiento->cargo_id);
    }

    public function test_se_puede_correr_dos_veces_sin_duplicar_ni_registrar_actividad(): void
    {
        $this->seed(MigracionPersonalSeeder::class);
        $this->seed(MigracionPersonalSeeder::class);

        $this->assertSame(78, User::query()->count());
        $this->assertSame(135, Movimiento::query()->count());
        $this->assertSame(0, Activity::query()->count());
    }
}

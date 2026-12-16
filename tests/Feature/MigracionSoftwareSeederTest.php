<?php

namespace Tests\Feature;

use App\Enums\CategoriasSoftware;
use App\Models\CategoriaSoftware;
use App\Models\Software;
use App\Models\SoftwareUsuario;
use App\Models\User;
use Database\Seeders\CategoriaSoftwareSeeder;
use Database\Seeders\MigracionPersonalSeeder;
use Database\Seeders\MigracionSoftwareSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * Paso 2 de la migración de datos reales: categorías, software y software de
 * cada usuario desde database/data-originales.
 */
class MigracionSoftwareSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MigracionPersonalSeeder::class);
    }

    public function test_migra_categorias_software_y_asignaciones(): void
    {
        $this->seed(MigracionSoftwareSeeder::class);

        $this->assertSame(10, CategoriaSoftware::query()->count());
        $this->assertSame(29, Software::query()->count());
        $this->assertSame(606, SoftwareUsuario::query()->count());
        $this->assertTrue(CategoriaSoftware::query()->get()->every(fn (CategoriaSoftware $categoria): bool => $categoria->enum() !== null));
    }

    public function test_cada_programa_queda_en_la_categoria_del_enum(): void
    {
        $this->seed(MigracionSoftwareSeeder::class);

        $this->assertSame(CategoriasSoftware::SoftwareVPN, Software::query()->where('nombre_software', 'FortiClient VPN')->sole()->categoria->enum());
        $this->assertSame(CategoriasSoftware::Antivirus, Software::query()->where('nombre_software', 'FortiClient EMS')->sole()->categoria->enum());
        $this->assertSame(CategoriasSoftware::Microsoft, Software::query()->where('nombre_software', 'Teams')->sole()->categoria->enum());
    }

    public function test_asigna_el_software_a_cada_usuario(): void
    {
        $this->seed(MigracionSoftwareSeeder::class);

        $jorge = User::query()->where('email', 'jorge@capitalsafi.com')->sole();

        $this->assertContains('FortiClient EMS', $jorge->softwareUsuarios()->with('software')->get()->pluck('software.nombre_software')->all());
    }

    public function test_el_seeder_de_categorias_completa_las_del_enum_sin_duplicar(): void
    {
        $this->seed(MigracionSoftwareSeeder::class);
        $this->seed(CategoriaSoftwareSeeder::class);

        $this->assertSame(count(CategoriasSoftware::cases()), CategoriaSoftware::query()->count());

        Software::factory()->create();
        $this->assertGreaterThan(29, Software::query()->max('id_software'));
    }

    public function test_se_puede_correr_dos_veces_sin_duplicar_ni_registrar_actividad(): void
    {
        $this->seed(MigracionSoftwareSeeder::class);
        $this->seed(MigracionSoftwareSeeder::class);

        $this->assertSame(29, Software::query()->count());
        $this->assertSame(606, SoftwareUsuario::query()->count());
        $this->assertSame(0, Activity::query()->count());
    }
}

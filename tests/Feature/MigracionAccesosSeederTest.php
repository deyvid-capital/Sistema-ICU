<?php

namespace Tests\Feature;

use App\Models\AccesoDaza;
use App\Models\AccesoInternet;
use App\Models\AccesoSharepoint;
use App\Models\AccesoSistema;
use App\Models\AccesoVirtual;
use App\Models\AccUdCompartida;
use App\Models\AzureAd;
use App\Models\NivelAcceso;
use App\Models\User;
use Database\Seeders\MigracionAccesosSeeder;
use Database\Seeders\MigracionPersonalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * Paso 3 de la migración de datos reales: catálogos y accesos de cada persona
 * desde database/data-originales.
 */
class MigracionAccesosSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MigracionPersonalSeeder::class);

        // El admin lo crea DatabaseSeeder; azure_ad.csv tiene su cuenta.
        User::factory()->create(['email' => 'ti@capitalsafi.com']);
    }

    public function test_migra_todos_los_accesos(): void
    {
        $this->seed(MigracionAccesosSeeder::class);

        $this->assertSame(184, AccesoSistema::query()->count());
        $this->assertSame(77, AccesoSharepoint::query()->count());
        $this->assertSame(39, AccesoInternet::query()->count());
        $this->assertSame(49, AccesoVirtual::query()->count());
        $this->assertSame(17, AccUdCompartida::query()->count());
        $this->assertSame(48, AzureAd::query()->count());
        $this->assertSame(170, AccesoDaza::query()->count());
        $this->assertSame(27, NivelAcceso::query()->count());
    }

    public function test_junta_en_un_acceso_los_varios_niveles_del_mismo_sistema(): void
    {
        $this->seed(MigracionAccesosSeeder::class);

        $vladimir = User::query()->where('email', 'vladimir@capitalsafi.com')->sole();
        $tenant = $vladimir->accesosSistemas()->whereHas('sistema', fn ($query) => $query->where('nombre_sistema', 'Tenant Microsoft'))->sole();

        $this->assertSame(10, $tenant->nivelesAcceso()->count());
        $this->assertStringContainsString('Exchange Administrador', (string) $tenant->niveles_texto);
    }

    public function test_importa_los_accesos_solo_por_vpn(): void
    {
        $this->seed(MigracionAccesosSeeder::class);

        $this->assertSame(29, AccesoVirtual::query()->whereNull('virtual_id')->whereNotNull('vpn_id')->count());
    }

    public function test_los_textos_coinciden_con_las_opciones_del_sistema(): void
    {
        $this->seed(MigracionAccesosSeeder::class);

        $this->assertSame(39, AccesoInternet::query()->where('nivel_acceso', 'Usuario Estándar')->count());
        $this->assertSame(0, AzureAd::query()->where('sincronizacion', 'Local/Nube')->count());
        $this->assertFalse(NivelAcceso::query()->where('nombre', 'Usuario Estandar')->exists());
    }

    public function test_se_puede_correr_dos_veces_sin_duplicar_ni_registrar_actividad(): void
    {
        $actividadAntes = Activity::query()->count();

        $this->seed(MigracionAccesosSeeder::class);
        $this->seed(MigracionAccesosSeeder::class);

        $this->assertSame(184, AccesoSistema::query()->count());
        $this->assertSame(192, DB::table('acceso_sistema_nivel')->count());
        $this->assertSame(49, AccesoVirtual::query()->count());
        $this->assertSame($actividadAntes, Activity::query()->count());
    }
}

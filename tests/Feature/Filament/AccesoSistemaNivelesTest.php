<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\AccesoSistemas\Pages\CreateAccesoSistema;
use App\Filament\Resources\AccesoSistemas\Pages\EditAccesoSistema;
use App\Models\AccesoSistema;
use App\Models\NivelAcceso;
use App\Models\Sistema;
use App\Models\User;
use Database\Seeders\NivelAccesoSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Un acceso a sistema puede tener varios niveles, del catálogo NivelAcceso, que se
 * administra desde el mismo selector. Usuario del sistema, fecha de inicio y
 * nivel son opcionales.
 */
class AccesoSistemaNivelesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn (): bool => true);

        $this->actingAs(User::factory()->create());
    }

    public function test_crea_un_acceso_con_varios_niveles(): void
    {
        $usuario = User::factory()->create();
        $sistema = Sistema::factory()->create();
        $exchange = NivelAcceso::factory()->create(['nombre' => 'Exchange Administrador']);
        $teams = NivelAcceso::factory()->create(['nombre' => 'Teams Administrador']);

        Livewire::test(CreateAccesoSistema::class)
            ->fillForm([
                'usuario_id' => $usuario->id,
                'id_sistema' => $sistema->id_sistema,
                'niveles_acceso' => [(string) $exchange->id, (string) $teams->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $acceso = AccesoSistema::query()->sole();

        $this->assertEqualsCanonicalizing([$exchange->id, $teams->id], $acceso->nivelesAcceso->modelKeys());
        $this->assertSame('Exchange Administrador, Teams Administrador', $acceso->niveles_texto);
    }

    public function test_usuario_del_sistema_fecha_y_nivel_son_opcionales(): void
    {
        $usuario = User::factory()->create();
        $sistema = Sistema::factory()->create();

        Livewire::test(CreateAccesoSistema::class)
            ->fillForm([
                'usuario_id' => $usuario->id,
                'id_sistema' => $sistema->id_sistema,
                'usuario_sistema' => null,
                'fecha_inicio' => null,
                'niveles_acceso' => [],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $acceso = AccesoSistema::query()->sole();

        $this->assertNull($acceso->usuario_sistema);
        $this->assertNull($acceso->fecha_inicio);
        $this->assertNull($acceso->niveles_texto);
    }

    public function test_fecha_de_fin_sin_fecha_de_inicio_es_valida(): void
    {
        Livewire::test(CreateAccesoSistema::class)
            ->fillForm([
                'usuario_id' => User::factory()->create()->id,
                'id_sistema' => Sistema::factory()->create()->id_sistema,
                'fecha_inicio' => null,
                'fecha_fin' => '2026-12-31',
            ])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_al_editar_carga_y_cambia_los_niveles(): void
    {
        $acceso = AccesoSistema::factory()->conNiveles('Usuario', 'Consultas')->create(['fecha_inicio' => '2026-01-10', 'fecha_fin' => null]);
        $administrador = NivelAcceso::factory()->create(['nombre' => 'Administrador']);
        $usuario = NivelAcceso::query()->where('nombre', 'Usuario')->sole();

        Livewire::test(EditAccesoSistema::class, ['record' => $acceso->getRouteKey()])
            ->assertSchemaStateSet(fn (array $state): bool => count($state['niveles_acceso']) === 2)
            ->fillForm(['niveles_acceso' => [(string) $usuario->id, (string) $administrador->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Administrador, Usuario', $acceso->fresh()->niveles_texto);
    }

    public function test_crea_un_nivel_desde_el_selector(): void
    {
        Livewire::test(CreateAccesoSistema::class)
            ->callAction(TestAction::make('createOption')->schemaComponent('niveles_acceso'), data: [
                'nombre' => ' Intune Administrador ',
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(NivelAcceso::class, ['nombre' => 'Intune Administrador']);
    }

    public function test_no_permite_niveles_repetidos_sin_distinguir_mayusculas(): void
    {
        NivelAcceso::factory()->create(['nombre' => 'Global Reader']);

        Livewire::test(CreateAccesoSistema::class)
            ->callAction(TestAction::make('createOption')->schemaComponent('niveles_acceso'), data: [
                'nombre' => 'global reader',
            ])
            ->assertHasFormErrors(['nombre']);

        $this->assertSame(1, NivelAcceso::query()->count());
    }

    public function test_no_elimina_un_nivel_en_uso(): void
    {
        AccesoSistema::factory()->conNiveles('Propietario')->create();
        $nivel = NivelAcceso::query()->where('nombre', 'Propietario')->sole();

        Livewire::test(CreateAccesoSistema::class)
            ->callAction(TestAction::make('deleteOption')->schemaComponent('niveles_acceso')->arguments(['value' => (string) $nivel->getKey()]))
            ->assertStatus(403);

        $this->assertModelExists($nivel);
    }

    public function test_elimina_un_nivel_sin_accesos(): void
    {
        $nivel = NivelAcceso::factory()->create();

        Livewire::test(CreateAccesoSistema::class)
            ->callAction(TestAction::make('deleteOption')->schemaComponent('niveles_acceso')->arguments(['value' => (string) $nivel->getKey()]))
            ->assertNotified('Opción eliminada');

        $this->assertModelMissing($nivel);
    }

    public function test_el_seeder_carga_la_lista_inicial_sin_duplicar(): void
    {
        $this->seed(NivelAccesoSeeder::class);
        $this->seed(NivelAccesoSeeder::class);

        $this->assertSame(count(NivelAccesoSeeder::NIVELES), NivelAcceso::query()->count());
        $this->assertDatabaseHas(NivelAcceso::class, ['nombre' => 'Ventanilla Única']);
    }
}

<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Users\Pages\ManageUserAccesos;
use App\Filament\Resources\Users\RelationManagers\UnidadesCompartidasRelationManager;
use App\Models\AccUdCompartida;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Una misma unidad compartida no se asigna dos veces al mismo usuario.
 * Las unidades se gestionan solo desde la ficha del usuario.
 */
class UnidadCompartidaUnicaTest extends TestCase
{
    use RefreshDatabase;

    private const MENSAJE = 'Este usuario ya tiene asignada esta unidad compartida.';

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn () => true);

        $this->actingAs(User::factory()->create());
    }

    public function test_no_se_asigna_dos_veces_la_misma_unidad_al_mismo_usuario(): void
    {
        $usuario = User::factory()->create();
        $this->unidad($usuario, 'Daza Producción (P)');

        $this->fichaDe($usuario)
            ->callTableAction('create', data: [
                'unidad_compartida' => 'Daza Producción (P)',
                'estado' => true,
            ])
            ->assertHasTableActionErrors(['unidad_compartida' => [self::MENSAJE]]);

        $this->assertSame(1, AccUdCompartida::query()->where('usuario_id', $usuario->getKey())->count());
    }

    public function test_el_mismo_usuario_puede_tener_otra_unidad_y_otro_usuario_la_misma(): void
    {
        $usuario = User::factory()->create();
        $otro = User::factory()->create();
        $this->unidad($usuario, 'Daza Producción (P)');

        $this->fichaDe($usuario)
            ->callTableAction('create', data: ['unidad_compartida' => 'Daza Test (T)', 'estado' => true])
            ->assertHasNoTableActionErrors();

        $this->fichaDe($otro)
            ->callTableAction('create', data: ['unidad_compartida' => 'Daza Producción (P)', 'estado' => true])
            ->assertHasNoTableActionErrors();

        $this->assertSame(2, AccUdCompartida::query()->where('usuario_id', $usuario->getKey())->count());
        $this->assertSame(1, AccUdCompartida::query()->where('usuario_id', $otro->getKey())->count());
    }

    public function test_editar_una_unidad_no_choca_consigo_misma(): void
    {
        $usuario = User::factory()->create();
        $unidad = $this->unidad($usuario, 'Daza Contingencia (Q)');

        $this->fichaDe($usuario)
            ->callAction(TestAction::make('edit')->table($unidad), ['estado' => false])
            ->assertHasNoTableActionErrors();

        $this->assertFalse((bool) $unidad->fresh()->estado);
    }

    public function test_ya_no_existe_el_resource_de_unidades_compartidas(): void
    {
        $this->assertFalse(class_exists('App\\Filament\\Resources\\AccUdCompartidas\\AccUdCompartidaResource'));
    }

    private function fichaDe(User $usuario): mixed
    {
        return Livewire::test(UnidadesCompartidasRelationManager::class, [
            'ownerRecord' => $usuario,
            'pageClass' => ManageUserAccesos::class,
        ]);
    }

    private function unidad(User $usuario, string $nombre): AccUdCompartida
    {
        return AccUdCompartida::query()->create([
            'usuario_id' => $usuario->getKey(),
            'unidad_compartida' => $nombre,
            'estado' => true,
        ]);
    }
}

<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Users\Pages\ManageUserAccesos;
use App\Filament\Resources\Users\RelationManagers\AzureAdRelationManager;
use App\Models\AzureAd;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cuenta Azure AD: se gestiona solo desde la ficha del usuario y hay una por usuario.
 */
class AzureAdFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn (): bool => true);

        $this->actingAs(User::factory()->create());
    }

    public function test_la_sincronizacion_por_defecto_es_una_opcion_valida(): void
    {
        $usuario = User::factory()->create();

        $this->fichaDe($usuario)
            ->mountTableAction('create')
            ->assertTableActionDataSet(['sincronizacion' => 'Local / Nube'])
            ->setTableActionData(['iniciales' => 'MRV'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas(AzureAd::class, [
            'usuario_id' => $usuario->id,
            'iniciales' => 'MRV',
            'sincronizacion' => 'Local / Nube',
        ]);
    }

    public function test_rechaza_la_opcion_retirada(): void
    {
        $this->fichaDe(User::factory()->create())
            ->callTableAction('create', data: [
                'iniciales' => 'MRV',
                'sincronizacion' => 'Local / No sincronizado',
            ])
            ->assertHasTableActionErrors(['sincronizacion' => 'in']);
    }

    public function test_un_usuario_no_puede_tener_dos_cuentas(): void
    {
        $usuario = User::factory()->create();
        AzureAd::factory()->create(['usuario_id' => $usuario->id, 'iniciales' => 'AAA']);

        $this->fichaDe($usuario)->assertTableActionHidden('create');

        $this->assertSame(1, AzureAd::query()->where('usuario_id', $usuario->id)->count());
    }

    public function test_un_usuario_sin_cuenta_vigente_puede_registrar_una(): void
    {
        $usuario = User::factory()->create();
        AzureAd::factory()->create(['usuario_id' => $usuario->id, 'iniciales' => 'OLD'])->delete();

        $this->fichaDe($usuario)
            ->assertTableActionVisible('create')
            ->callTableAction('create', data: ['iniciales' => 'NEW', 'sincronizacion' => 'Nube'])
            ->assertHasNoTableActionErrors();

        $this->assertSame(1, AzureAd::query()->where('usuario_id', $usuario->id)->count());
    }

    public function test_el_filtro_local_nube_encuentra_las_cuentas(): void
    {
        $usuario = User::factory()->create();
        $cuenta = AzureAd::factory()->create(['usuario_id' => $usuario->id, 'sincronizacion' => 'Local / Nube']);

        $this->fichaDe($usuario)
            ->filterTable('sincronizacion', 'Local / Nube')
            ->assertCanSeeTableRecords([$cuenta]);
    }

    public function test_ya_no_existe_el_resource_de_azure_ad(): void
    {
        $this->assertFalse(class_exists('App\\Filament\\Resources\\AzureAds\\AzureAdResource'));
    }

    private function fichaDe(User $usuario): mixed
    {
        return Livewire::test(AzureAdRelationManager::class, [
            'ownerRecord' => $usuario,
            'pageClass' => ManageUserAccesos::class,
        ]);
    }
}

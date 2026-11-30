<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\EntregaEquipos\Pages\EditEntregaEquipo;
use App\Filament\Resources\EntregaEquipos\RelationManagers\FirmantesRelationManager;
use App\Models\EntregaEquipo;
use App\Models\Firmante;
use App\Models\User;
use App\Support\FirmanteDocumentoConfig;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Los firmantes se gestionan solo desde su documento (trait
 * GestionaFirmantesDelDocumento); ya no existe FirmanteResource.
 */
class FirmantesRelationManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn (): bool => true);

        $this->actingAs(User::factory()->create());
    }

    public function test_el_resource_de_firmantes_ya_no_existe(): void
    {
        $this->assertFalse(class_exists('App\Filament\Resources\Firmantes\FirmanteResource'));
    }

    public function test_agrega_un_firmante_con_una_posicion_del_documento(): void
    {
        $entrega = EntregaEquipo::factory()->create();
        $firmante = User::factory()->create();
        $posicion = array_key_first(FirmanteDocumentoConfig::optionsFor(EntregaEquipo::class));

        Livewire::test(FirmantesRelationManager::class, ['ownerRecord' => $entrega, 'pageClass' => EditEntregaEquipo::class])
            ->assertOk()
            ->assertTableColumnDoesNotExist('documento_type')
            ->callAction(TestAction::make(CreateAction::class)->table(), data: [
                'usuario_id' => $firmante->getKey(),
                'fecha' => now()->toDateString(),
                'posicion' => $posicion,
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(Firmante::class, [
            'usuario_id' => $firmante->getKey(),
            'documento_type' => $entrega->getMorphClass(),
            'documento_id' => $entrega->getKey(),
            'posicion' => $posicion,
        ]);
    }
}

<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Areas\Pages\EditArea;
use App\Filament\Resources\Areas\RelationManagers\CargosRelationManager;
use App\Models\Area;
use App\Models\Cargo;
use App\Models\Software;
use App\Models\SoftwareCargo;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * El software autorizado de un cargo se gestiona desde el formulario del cargo
 * en Áreas → Cargos; ya no existen los resources de cargos ni de software por cargo.
 */
class CargoSoftwareDelCargoTest extends TestCase
{
    use RefreshDatabase;

    private bool $denegarSoftwareCargo = false;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn (User $user, string $ability, array $arguments = []): bool => ! ($this->denegarSoftwareCargo && ($arguments[0] ?? null) === SoftwareCargo::class));

        $this->actingAs(User::factory()->create());
    }

    public function test_el_resource_software_por_cargo_ya_no_existe(): void
    {
        $this->assertFalse(class_exists('App\Filament\Resources\SoftwareCargos\SoftwareCargoResource'));
        $this->assertFalse(class_exists('App\Filament\Resources\Cargos\CargoResource'));
    }

    public function test_crea_un_cargo_con_varios_software_en_un_solo_envio(): void
    {
        $area = Area::factory()->create();
        $software = Software::factory()->count(3)->create();

        $this->cargosDelArea($area)
            ->callAction(TestAction::make(CreateAction::class)->table(), data: [
                'cargo' => 'Analista de riesgos',
                'software_ids' => $software->pluck('id_software')->map(fn (int $id): string => (string) $id)->all(),
            ])
            ->assertHasNoFormErrors();

        $cargo = Cargo::query()->where('cargo', 'Analista de riesgos')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            $software->pluck('id_software')->all(),
            $cargo->softwareCargos()->pluck('software_id')->all(),
        );
    }

    public function test_editar_carga_el_software_actual_y_sincroniza_altas_y_bajas(): void
    {
        $cargo = Cargo::factory()->create();
        [$queda, $sale, $entra] = Software::factory()->count(3)->create();

        $relacionQueQueda = SoftwareCargo::factory()->create(['cargo_id' => $cargo->id_cargo, 'software_id' => $queda->id_software]);
        SoftwareCargo::factory()->create(['cargo_id' => $cargo->id_cargo, 'software_id' => $sale->id_software]);

        $this->cargosDelArea($cargo->area)
            ->mountAction(TestAction::make(EditAction::class)->table($cargo))
            ->assertActionDataSet(['software_ids' => [(string) $queda->id_software, (string) $sale->id_software]])
            ->setActionData(['software_ids' => [(string) $queda->id_software, (string) $entra->id_software]])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $this->assertEqualsCanonicalizing(
            [$queda->id_software, $entra->id_software],
            $cargo->softwareCargos()->pluck('software_id')->all(),
        );
        $this->assertModelExists($relacionQueQueda);
    }

    public function test_el_mismo_software_puede_pertenecer_a_varios_cargos(): void
    {
        $cargo = Cargo::factory()->create();
        $otroCargo = Cargo::factory()->create();
        $software = Software::factory()->create();

        SoftwareCargo::factory()->create(['cargo_id' => $cargo->id_cargo, 'software_id' => $software->id_software]);

        $this->cargosDelArea($otroCargo->area)
            ->callAction(TestAction::make(EditAction::class)->table($otroCargo), data: [
                'software_ids' => [(string) $software->id_software],
            ])
            ->assertHasNoFormErrors();

        $this->assertSame(2, SoftwareCargo::query()->where('software_id', $software->id_software)->count());
    }

    public function test_desde_areas_se_crea_un_cargo_con_su_software(): void
    {
        $area = Area::factory()->create();
        $software = Software::factory()->create();

        Livewire::test(CargosRelationManager::class, ['ownerRecord' => $area, 'pageClass' => EditArea::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), data: [
                'cargo' => 'Jefe de sistemas',
                'software_ids' => [(string) $software->id_software],
            ])
            ->assertHasNoFormErrors();

        $cargo = Cargo::query()->where('cargo', 'Jefe de sistemas')->firstOrFail();

        $this->assertSame($area->getKey(), $cargo->area_id);
        $this->assertSame([$software->id_software], $cargo->softwareCargos()->pluck('software_id')->all());
    }

    public function test_sin_permiso_de_software_por_cargo_el_campo_no_se_muestra(): void
    {
        $this->denegarSoftwareCargo = true;

        $this->cargosDelArea(Area::factory()->create())
            ->mountAction(TestAction::make(CreateAction::class)->table())
            ->assertFormFieldDoesNotExist('software_ids');
    }

    private function cargosDelArea(Area $area): Testable
    {
        return Livewire::test(CargosRelationManager::class, ['ownerRecord' => $area, 'pageClass' => EditArea::class]);
    }
}

<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Resources\Areas\Pages\ListAreas;
use App\Models\Area;
use App\Models\Cargo;
use App\Models\User;
use Filament\Actions\ImportAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class AreaCargoRelationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // User doesn't implement FilamentUser, so Filament's panel Authenticate
        // middleware only allows access when app.env is 'local' (see
        // vendor/filament/filament/src/Http/Middleware/Authenticate.php). Tests
        // run under 'testing', and no Policies exist yet either (tracked
        // separately) — bypass both only for this test to exercise real pages.
        config(['app.env' => 'local']);
        Gate::before(fn () => true);

        $this->actingAs(User::factory()->conRol()->create());
    }

    public function test_area_has_many_cargos(): void
    {
        $area = Area::factory()->create();
        Cargo::factory()->count(3)->create(['area_id' => $area->id_area]);

        $this->assertSame(3, $area->cargos()->count());
    }

    public function test_area_view_page_loads_with_cargos_relation_manager(): void
    {
        $area = Area::factory()->create();
        Cargo::factory()->create(['area_id' => $area->id_area]);

        $response = $this->get(AreaResource::getUrl('view', ['record' => $area]));

        $response->assertSuccessful();
    }

    public function test_los_cargos_ya_no_tienen_resource_propio_y_se_importan_desde_areas(): void
    {
        $this->assertFalse(class_exists('App\Filament\Resources\Cargos\CargoResource'));

        Livewire::test(ListAreas::class)
            ->assertActionExists(TestAction::make('importarCargos')->table())
            ->assertActionExists(TestAction::make(ImportAction::class)->table());
    }
}

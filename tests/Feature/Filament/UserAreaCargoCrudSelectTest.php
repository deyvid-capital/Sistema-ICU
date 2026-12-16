<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\Area;
use App\Models\Cargo;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class UserAreaCargoCrudSelectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        UserResource::skipAuthorization();
        Gate::before(fn (): bool => true);

        $this->actingAs(User::factory()->create());
    }

    public function test_crear_un_area_la_selecciona_y_limpia_el_cargo(): void
    {
        $area = Area::factory()->create();
        $cargo = Cargo::factory()->create(['area_id' => $area->id_area]);

        Livewire::test(CreateUser::class)
            ->fillForm(['id_area' => (string) $area->id_area, 'id_cargo' => (string) $cargo->id_cargo])
            ->callAction(TestAction::make('createOption')->schemaComponent('id_area'), data: ['area' => 'Auditoría Interna'])
            ->assertHasNoFormErrors()
            ->assertSchemaStateSet([
                'id_area' => (string) Area::query()->where('area', 'Auditoría Interna')->value('id_area'),
                'id_cargo' => null,
            ]);
    }

    public function test_crear_un_cargo_lo_guarda_en_el_area_elegida(): void
    {
        $area = Area::factory()->create();

        Livewire::test(CreateUser::class)
            ->fillForm(['id_area' => (string) $area->id_area])
            ->callAction(TestAction::make('createOption')->schemaComponent('id_cargo'), data: ['cargo' => 'Auditor Junior'])
            ->assertHasNoFormErrors()
            ->assertSchemaStateSet([
                'id_cargo' => (string) Cargo::query()->where('cargo', 'Auditor Junior')->value('id_cargo'),
            ]);

        $this->assertDatabaseHas(Cargo::class, ['cargo' => 'Auditor Junior', 'area_id' => $area->id_area]);
    }

    public function test_no_acepta_nombres_repetidos_sin_importar_mayusculas(): void
    {
        Area::factory()->create(['area' => 'Contabilidad']);

        Livewire::test(CreateUser::class)
            ->callAction(TestAction::make('createOption')->schemaComponent('id_area'), data: ['area' => 'CONTABILIDAD'])
            ->assertHasActionErrors(['area']);

        $this->assertSame(1, Area::query()->whereRaw('lower(area) = ?', ['contabilidad'])->count());
    }

    public function test_el_mismo_cargo_puede_existir_en_otra_area(): void
    {
        $marketing = Area::factory()->create();
        $inversiones = Area::factory()->create();
        Cargo::factory()->create(['area_id' => $marketing->id_area, 'cargo' => 'Consultor']);

        Livewire::test(CreateUser::class)
            ->fillForm(['id_area' => (string) $inversiones->id_area])
            ->callAction(TestAction::make('createOption')->schemaComponent('id_cargo'), data: ['cargo' => 'Consultor'])
            ->assertHasNoActionErrors();

        $this->assertSame(2, Cargo::query()->where('cargo', 'Consultor')->count());
    }

    public function test_no_repite_un_cargo_dentro_de_la_misma_area(): void
    {
        $area = Area::factory()->create();
        Cargo::factory()->create(['area_id' => $area->id_area, 'cargo' => 'Consultor']);

        Livewire::test(CreateUser::class)
            ->fillForm(['id_area' => (string) $area->id_area])
            ->callAction(TestAction::make('createOption')->schemaComponent('id_cargo'), data: ['cargo' => 'CONSULTOR'])
            ->assertHasActionErrors(['cargo']);

        $this->assertSame(1, Cargo::query()->whereRaw('lower(cargo) = ?', ['consultor'])->count());
    }

    public function test_editar_un_area_cambia_su_nombre(): void
    {
        $area = Area::factory()->create(['area' => 'Sistemas']);

        Livewire::test(CreateUser::class)
            ->fillForm(['id_area' => (string) $area->id_area])
            ->mountAction(TestAction::make('editOption')->schemaComponent('id_area')->arguments(['value' => (string) $area->id_area]))
            ->assertActionDataSet(['area' => 'Sistemas'])
            ->setActionData(['area' => 'Tecnología'])
            ->callMountedAction()
            ->assertNotified('Opción actualizada');

        $this->assertSame('Tecnología', $area->fresh()->area);
    }

    public function test_solo_ofrece_los_cargos_del_area_elegida(): void
    {
        $area = Area::factory()->create();
        $otraArea = Area::factory()->create();
        $cargoDeOtraArea = Cargo::factory()->create(['area_id' => $otraArea->id_area]);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'nombres' => 'Ana',
                'apellidos' => 'Pérez',
                'email' => 'ana.perez@example.com',
                'telefono' => '7123-4567',
                'id_area' => (string) $area->id_area,
                'id_cargo' => (string) $cargoDeOtraArea->id_cargo,
            ])
            ->call('create')
            ->assertHasFormErrors(['id_cargo']);
    }

    public function test_no_se_puede_eliminar_un_area_o_cargo_en_uso(): void
    {
        $area = Area::factory()->create();
        $cargo = Cargo::factory()->create(['area_id' => $area->id_area]);
        User::factory()->create(['id_area' => $area->id_area, 'id_cargo' => $cargo->id_cargo]);

        Livewire::test(CreateUser::class)
            ->fillForm(['id_area' => (string) $area->id_area])
            ->callAction(TestAction::make('deleteOption')->schemaComponent('id_area')->arguments(['value' => (string) $area->id_area]))
            ->assertStatus(403);

        Livewire::test(CreateUser::class)
            ->fillForm(['id_area' => (string) $area->id_area])
            ->callAction(TestAction::make('deleteOption')->schemaComponent('id_cargo')->arguments(['value' => (string) $cargo->id_cargo]))
            ->assertStatus(403);

        $this->assertModelExists($area);
        $this->assertModelExists($cargo);
    }

    public function test_un_cargo_sin_uso_se_puede_eliminar(): void
    {
        $area = Area::factory()->create();
        $cargo = Cargo::factory()->create(['area_id' => $area->id_area]);

        Livewire::test(CreateUser::class)
            ->fillForm(['id_area' => (string) $area->id_area, 'id_cargo' => (string) $cargo->id_cargo])
            ->callAction(TestAction::make('deleteOption')->schemaComponent('id_cargo')->arguments(['value' => (string) $cargo->id_cargo]))
            ->assertNotified('Opción eliminada')
            ->assertSchemaStateSet(['id_cargo' => null]);

        $this->assertModelMissing($cargo);
    }
}

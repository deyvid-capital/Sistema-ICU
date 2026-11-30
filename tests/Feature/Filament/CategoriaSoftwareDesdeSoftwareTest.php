<?php

namespace Tests\Feature\Filament;

use App\Enums\CategoriasSoftware;
use App\Filament\Resources\Software\Pages\CreateSoftware;
use App\Filament\Resources\Software\Pages\EditSoftware;
use App\Models\CategoriaSoftware;
use App\Models\Software;
use App\Models\User;
use Database\Seeders\CategoriaSoftwareSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Support\Exceptions\Halt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Las categorías de software se gestionan desde el campo «Categoría» del
 * formulario de software (CrudSelect); ya no existe su resource.
 */
class CategoriaSoftwareDesdeSoftwareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn (): bool => true);

        $this->actingAs(User::factory()->create());
    }

    public function test_el_resource_de_categorias_ya_no_existe(): void
    {
        $this->assertFalse(class_exists('App\Filament\Resources\CategoriasSoftware\CategoriaSoftwareResource'));
    }

    public function test_el_seeder_carga_una_categoria_por_caso_del_enum_sin_duplicar(): void
    {
        $this->seed(CategoriaSoftwareSeeder::class);
        $this->seed(CategoriaSoftwareSeeder::class);

        $this->assertSame(count(CategoriasSoftware::cases()), CategoriaSoftware::query()->count());
        $this->assertDatabaseHas(CategoriaSoftware::class, ['codigo' => 'soporte_remoto', 'nombre' => 'Soporte remoto']);
    }

    public function test_crea_una_categoria_con_codigo_a_partir_del_nombre_y_queda_seleccionada(): void
    {
        Livewire::test(CreateSoftware::class)
            ->callAction(TestAction::make('createOption')->schemaComponent('categoria_id'), data: [
                'nombre' => 'Diseño gráfico',
            ])
            ->assertHasNoFormErrors()
            ->assertSchemaStateSet(['categoria_id' => (string) CategoriaSoftware::query()->where('codigo', 'diseno_grafico')->value('id_categoria')]);

        $this->assertDatabaseHas(CategoriaSoftware::class, ['nombre' => 'Diseño gráfico', 'codigo' => 'diseno_grafico']);
    }

    public function test_si_el_codigo_ya_existe_agrega_un_sufijo(): void
    {
        CategoriaSoftware::factory()->create(['nombre' => 'Diseño', 'codigo' => 'diseno_grafico']);

        Livewire::test(CreateSoftware::class)
            ->callAction(TestAction::make('createOption')->schemaComponent('categoria_id'), data: [
                'nombre' => 'Diseño gráfico',
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(CategoriaSoftware::class, ['nombre' => 'Diseño gráfico', 'codigo' => 'diseno_grafico_2']);
    }

    public function test_el_nombre_es_unico_sin_distinguir_mayusculas(): void
    {
        CategoriaSoftware::factory()->create(['nombre' => 'Navegadores', 'codigo' => 'navegadores']);

        Livewire::test(CreateSoftware::class)
            ->callAction(TestAction::make('createOption')->schemaComponent('categoria_id'), data: [
                'nombre' => 'navegadores',
            ])
            ->assertHasFormErrors(['nombre']);

        $this->assertSame(1, CategoriaSoftware::query()->count());
    }

    public function test_editar_cambia_el_nombre_pero_no_el_codigo(): void
    {
        $categoria = CategoriaSoftware::factory()->create(['nombre' => 'PDF', 'codigo' => 'pdf']);

        Livewire::test(CreateSoftware::class)
            ->mountAction(TestAction::make('editOption')->schemaComponent('categoria_id')->arguments(['value' => (string) $categoria->getKey()]))
            ->assertActionDataSet(['nombre' => 'PDF'])
            ->setActionData(['nombre' => 'Lectores PDF'])
            ->callMountedAction()
            ->assertNotified('Opción actualizada');

        $this->assertDatabaseHas(CategoriaSoftware::class, ['id_categoria' => $categoria->getKey(), 'nombre' => 'Lectores PDF', 'codigo' => 'pdf']);
    }

    public function test_el_software_se_registra_con_su_categoria(): void
    {
        $categoria = CategoriaSoftware::deEnum(CategoriasSoftware::Navegadores);

        Livewire::test(CreateSoftware::class)
            ->fillForm([
                'nombre_software' => 'Chrome',
                'categoria_id' => (string) $categoria->getKey(),
                'estado' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($categoria->getKey(), Software::query()->where('nombre_software', 'Chrome')->value('categoria_id'));
    }

    public function test_editar_un_software_conserva_su_categoria(): void
    {
        $software = Software::factory()->create();

        Livewire::test(EditSoftware::class, ['record' => $software->getKey()])
            ->assertSchemaStateSet(['categoria_id' => $software->categoria_id])
            ->call('save')
            ->assertHasNoFormErrors();
    }

    public function test_no_se_ofrece_eliminar_categorias_del_enum_ni_con_software(): void
    {
        $delEnum = CategoriaSoftware::deEnum(CategoriasSoftware::PDF);
        $conSoftware = CategoriaSoftware::factory()->create(['codigo' => 'propia_con_software']);
        Software::factory()->for($conSoftware, 'categoria')->create();

        foreach ([$delEnum, $conSoftware] as $categoria) {
            Livewire::test(CreateSoftware::class)
                ->callAction(TestAction::make('deleteOption')->schemaComponent('categoria_id')->arguments(['value' => (string) $categoria->getKey()]))
                ->assertStatus(403);

            $this->assertModelExists($categoria);
        }
    }

    public function test_elimina_una_categoria_propia_sin_software(): void
    {
        $categoria = CategoriaSoftware::factory()->create(['codigo' => 'propia_vacia']);

        Livewire::test(CreateSoftware::class)
            ->callAction(TestAction::make('deleteOption')->schemaComponent('categoria_id')->arguments(['value' => (string) $categoria->getKey()]))
            ->assertNotified('Opción eliminada');

        $this->assertModelMissing($categoria);
    }

    public function test_el_modelo_no_se_borra_si_tiene_software(): void
    {
        $categoria = CategoriaSoftware::factory()->create();
        Software::factory()->for($categoria, 'categoria')->create();

        try {
            $categoria->delete();
            $this->fail('Se esperaba que el borrado se detuviera.');
        } catch (Halt) {
            $this->assertModelExists($categoria);
        }
    }
}

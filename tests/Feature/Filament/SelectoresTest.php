<?php

namespace Tests\Feature\Filament;

use App\Enums\EstadoEquipo;
use App\Filament\Forms\Components\CrudSelect;
use App\Filament\Resources\EntregaCelulars\EntregaCelularResource;
use App\Filament\Resources\EntregaCelulars\Pages\CreateEntregaCelular;
use App\Filament\Resources\EntregaEquipos\EntregaEquipoResource;
use App\Filament\Resources\EntregaEquipos\Pages\CreateEntregaEquipo;
use App\Filament\Resources\RecepcionCelulars\Pages\CreateRecepcionCelular;
use App\Filament\Resources\RecepcionCelulars\RecepcionCelularResource;
use App\Models\Area;
use App\Models\Cargo;
use App\Models\Celular;
use App\Models\Equipo;
use App\Models\User;
use App\Services\Asignaciones\AsignacionesCelular;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class SelectoresTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        EntregaEquipoResource::skipAuthorization();
        EntregaCelularResource::skipAuthorization();
        RecepcionCelularResource::skipAuthorization();
        Gate::before(fn (): bool => true);

        $this->actingAs(User::factory()->create());
    }

    public function test_el_selector_de_equipo_muestra_service_tag_y_nombre_en_dos_lineas_sin_estado(): void
    {
        Equipo::factory()->create([
            'service_tag' => 'ABC1234',
            'nombre_equipo' => 'Laptop Contabilidad',
            'estado' => EstadoEquipo::SinAsignar,
        ]);

        $opcion = $this->opcion('service_tag', 'ABC1234');

        $this->assertSame('ABC1234', $opcion['value']);
        $this->assertSame('S.T.: ABC1234', $opcion['label']);
        $this->assertSame('Nombre de equipo: Laptop Contabilidad', $opcion['description']);
        $this->assertNull($opcion['badge']);
    }

    public function test_solo_ofrece_equipos_sin_asignar_al_crear(): void
    {
        Equipo::factory()->create(['service_tag' => 'LIBRE01', 'estado' => EstadoEquipo::SinAsignar]);
        Equipo::factory()->create(['service_tag' => 'OCUPADO01', 'estado' => EstadoEquipo::Asignado]);

        $valores = array_column($this->opciones('service_tag'), 'value');

        $this->assertContains('LIBRE01', $valores);
        $this->assertNotContains('OCUPADO01', $valores);
    }

    public function test_el_selector_de_usuario_muestra_cargo_y_area(): void
    {
        $area = Area::factory()->create(['area' => 'Finanzas']);
        $cargo = Cargo::factory()->create(['cargo' => 'Contador', 'area_id' => $area->id_area]);
        $ana = User::factory()->create(['name' => 'Ana Rojas', 'id_area' => $area->id_area, 'id_cargo' => $cargo->id_cargo]);

        $opcion = $this->opcion('usuario_id', (string) $ana->getKey());

        $this->assertSame('Ana Rojas', $opcion['label']);
        $this->assertSame('Contador · Finanzas', $opcion['description']);
    }

    public function test_sin_formularios_no_ofrece_crear_editar_ni_eliminar(): void
    {
        Equipo::factory()->create(['service_tag' => 'LIBRE02', 'estado' => EstadoEquipo::SinAsignar]);

        $campo = $this->campo('service_tag');
        $opcion = $this->opcion('service_tag', 'LIBRE02');

        $this->assertNull($campo->getAction('createOption'));
        $this->assertFalse($campo->hasOptionMenu());
        $this->assertFalse($opcion['canEdit']);
        $this->assertFalse($opcion['canDelete']);
    }

    public function test_el_selector_de_celular_muestra_marca_modelo_e_imei(): void
    {
        $celular = Celular::factory()->create(['marca' => 'Samsung', 'modelo' => 'Galaxy S21', 'imei' => '350000000000001']);

        $opcion = $this->opcion('celular_id', (string) $celular->getKey(), CreateEntregaCelular::class);

        $this->assertSame('Samsung Galaxy S21', $opcion['label']);
        $this->assertSame('IMEI: 350000000000001', $opcion['description']);
    }

    public function test_el_selector_de_entrega_de_celular_muestra_usuario_numero_y_fecha(): void
    {
        $celular = Celular::factory()->create(['marca' => 'Apple', 'modelo' => 'iPhone 13']);
        $usuario = User::factory()->create(['name' => 'Luis Paz']);
        $entrega = app(AsignacionesCelular::class)->entregar($celular->getKey(), $usuario->getKey(), [
            'numero' => '007-2026',
            'fecha' => '2026-11-03',
        ]);

        $opcion = $this->opcion('asignacion_id', (string) $entrega->asignacion_id, CreateRecepcionCelular::class);

        $this->assertSame('Apple iPhone 13', $opcion['label']);
        $this->assertSame('Luis Paz · Entrega N° 007-2026 del 03/11/2026', $opcion['description']);
    }

    public function test_la_recepcion_solo_ofrece_entregas_pendientes(): void
    {
        $gestor = app(AsignacionesCelular::class);
        $pendiente = $gestor->entregar(Celular::factory()->create()->getKey(), User::factory()->create()->getKey(), ['fecha' => '2026-11-03']);
        $recibida = $gestor->entregar(Celular::factory()->create()->getKey(), User::factory()->create()->getKey(), ['fecha' => '2026-11-03']);
        $gestor->recibir($recibida->asignacion, ['fecha' => '2026-11-04']);

        $valores = array_column($this->opciones('asignacion_id', CreateRecepcionCelular::class), 'value');

        $this->assertContains((string) $pendiente->asignacion_id, $valores);
        $this->assertNotContains((string) $recibida->asignacion_id, $valores);
    }

    /**
     * @param  class-string  $pagina
     */
    private function campo(string $nombre, string $pagina = CreateEntregaEquipo::class): CrudSelect
    {
        $livewire = Livewire::test($pagina)->instance();

        return $livewire->form->getFlatComponents(withHidden: true)[$nombre];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function opciones(string $campo, string $pagina = CreateEntregaEquipo::class): array
    {
        return $this->campo($campo, $pagina)->getOptionsForJs();
    }

    /**
     * @return array<string, mixed>
     */
    private function opcion(string $campo, string $valor, string $pagina = CreateEntregaEquipo::class): array
    {
        $opcion = collect($this->opciones($campo, $pagina))->firstWhere('value', $valor);

        $this->assertNotNull($opcion, "No se encontró la opción {$valor} en {$campo}.");

        return $opcion;
    }
}

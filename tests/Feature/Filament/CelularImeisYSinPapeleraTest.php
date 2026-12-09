<?php

namespace Tests\Feature\Filament;

use App\Enums\OrigenRecepcion;
use App\Filament\Resources\Celulares\Pages\CreateCelular;
use App\Models\AsigCelular;
use App\Models\Celular;
use App\Models\EntregaCelular;
use App\Models\Firmante;
use App\Models\PdfCelular;
use App\Models\User;
use Filament\Support\Exceptions\Halt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Celulares: id uuid automático, IMEI en texto libre y sin papelera.
 */
class CelularImeisYSinPapeleraTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn (): bool => true);

        $this->actingAs(User::factory()->create());
    }

    public function test_las_tablas_de_celulares_no_tienen_papelera(): void
    {
        foreach (['celulares', 'asignaciones_celulares', 'cargadores_celulares', 'asignaciones_cargadores_celulares', 'entregas_celulares', 'recepciones_celulares'] as $tabla) {
            $this->assertFalse(Schema::hasColumn($tabla, 'deleted_at'), "{$tabla} no debería tener deleted_at");
        }
    }

    public function test_el_id_es_un_uuid_automatico_y_el_formulario_no_lo_pide(): void
    {
        Livewire::test(CreateCelular::class)
            ->assertFormFieldDoesNotExist('id')
            ->fillForm(['marca' => 'Samsung', 'modelo' => 'A54', 'imei' => '356789101234599', ...$this->datosTecnicos()])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(Str::isUuid(Celular::query()->where('modelo', 'A54')->value('id')));
    }

    public function test_el_imei_es_texto_libre_y_puede_llevar_dos(): void
    {
        Livewire::test(CreateCelular::class)
            ->fillForm(['marca' => 'Apple', 'modelo' => 'iPhone 13', 'imei' => '356789101234581 / 356789101234599', ...$this->datosTecnicos()])
            ->call('create')
            ->assertHasNoFormErrors();

        $celular = Celular::query()->where('modelo', 'iPhone 13')->firstOrFail();

        $this->assertSame('356789101234581 / 356789101234599', $celular->imei);
        $this->assertSame('Apple iPhone 13', $celular->etiqueta);
    }

    public function test_el_imei_no_puede_pasar_de_100_caracteres(): void
    {
        Livewire::test(CreateCelular::class)
            ->fillForm(['marca' => 'Apple', 'imei' => str_repeat('1', 101)])
            ->call('create')
            ->assertHasFormErrors(['imei' => 'max']);

        $this->assertSame(0, Celular::query()->count());
    }

    public function test_la_etiqueta_usa_marca_y_modelo_o_celular_si_no_hay_datos(): void
    {
        $this->assertSame('Samsung A54', Celular::factory()->make(['marca' => 'Samsung', 'modelo' => 'A54'])->etiqueta);
        $this->assertSame('Samsung', Celular::factory()->make(['marca' => 'Samsung', 'modelo' => null])->etiqueta);
        $this->assertSame('A54', Celular::factory()->make(['marca' => null, 'modelo' => 'A54'])->etiqueta);
        $this->assertSame('Celular', Celular::factory()->make(['marca' => null, 'modelo' => null])->etiqueta);
    }

    public function test_eliminar_un_celular_sin_historial_lo_borra_de_verdad(): void
    {
        $celular = Celular::factory()->create();

        $celular->delete();

        $this->assertDatabaseMissing('celulares', ['id' => $celular->getKey()]);
    }

    public function test_no_se_elimina_un_celular_con_asignaciones(): void
    {
        $asignacion = AsigCelular::factory()->create();

        $this->expectException(Halt::class);

        $asignacion->celular->delete();
    }

    public function test_no_se_elimina_una_asignacion_con_entregas(): void
    {
        $entrega = EntregaCelular::factory()->create();

        try {
            $entrega->asignacion->delete();
            $this->fail('Se esperaba que el borrado se detuviera.');
        } catch (Halt) {
            $this->assertModelExists($entrega->asignacion);
            $this->assertModelExists($entrega);
        }
    }

    public function test_eliminar_una_entrega_borra_sus_pdf_y_firmantes(): void
    {
        $entrega = EntregaCelular::factory()->create();
        $pdf = PdfCelular::factory()->create(['documento_id' => $entrega->getKey(), 'documento_type' => EntregaCelular::class]);
        $firmante = Firmante::query()->create([
            'usuario_id' => User::factory()->create()->getKey(),
            'fecha' => now(),
            'posicion' => 'izquierda',
            'documento_id' => $entrega->getKey(),
            'documento_type' => EntregaCelular::class,
        ]);

        $entrega->delete();

        $this->assertDatabaseMissing('entregas_celulares', ['id' => $entrega->getKey()]);
        $this->assertModelMissing($pdf);
        $this->assertDatabaseMissing('firmantes', ['id' => $firmante->getKey()]);
    }

    public function test_eliminar_un_usuario_recibe_sus_celulares_sin_borrar_el_historial(): void
    {
        $abierta = AsigCelular::factory()->create(['fecha_inicio' => today()->subMonth(), 'fecha_fin' => null]);
        $cerrada = AsigCelular::factory()->create([
            'usuario_id' => $abierta->usuario_id,
            'fecha_inicio' => today()->subYear(),
            'fecha_fin' => today()->subMonths(6),
        ]);

        $abierta->usuario->delete();

        $this->assertModelExists($abierta);
        $this->assertTrue($abierta->fresh()->fecha_fin->isToday());
        $this->assertSame(OrigenRecepcion::UsuarioEliminado, $abierta->fresh()->recepcion->origen);
        $this->assertTrue($cerrada->fresh()->fecha_fin->equalTo(today()->subMonths(6)));
    }

    public function test_una_entrega_de_hoy_se_recibe_el_mismo_dia_al_eliminar_al_usuario(): void
    {
        $asignacion = AsigCelular::factory()->create(['fecha_inicio' => today(), 'fecha_fin' => null]);

        $asignacion->usuario->delete();

        $this->assertTrue($asignacion->fresh()->fecha_fin->isToday());
    }

    /**
     * Datos técnicos que el formulario exige desde que son obligatorios.
     *
     * @return array<string, string>
     */
    private function datosTecnicos(): array
    {
        return [
            'procesador' => 'Snapdragon 888',
            'disco' => '128 GB',
            'ram' => '8 GB',
            'bateria' => '4500 mAh',
        ];
    }
}

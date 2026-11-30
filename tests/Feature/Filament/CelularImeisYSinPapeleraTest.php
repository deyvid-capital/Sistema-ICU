<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Celulares\Pages\CreateCelular;
use App\Filament\Resources\Celulares\Pages\EditCelular;
use App\Models\AsigCelular;
use App\Models\Celular;
use App\Models\EntregaCelular;
use App\Models\Firmante;
use App\Models\PdfCelular;
use App\Models\User;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Celulares: id uuid automático, uno o dos IMEI únicos y sin papelera.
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
            ->fillForm(['marca' => 'Samsung', 'modelo' => 'A54', 'imeis' => ['356789101234599']])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(Str::isUuid(Celular::query()->where('modelo', 'A54')->value('id')));
    }

    public function test_acepta_dos_imei_y_los_guarda_ordenados(): void
    {
        $celular = Celular::factory()->create(['imeis' => ['356789101234599', ' 356789101234581 ']]);

        $this->assertSame(['356789101234581', '356789101234599'], $celular->fresh()->imeis);
        $this->assertSame("{$celular->marca} {$celular->modelo} · IMEI 356789101234581 / 356789101234599", $celular->fresh()->etiqueta);
    }

    public function test_rechaza_mas_de_dos_imei_formato_invalido_y_repetidos(): void
    {
        foreach ([
            ['356789101234599', '356789101234581', '356789101234573'],
            ['12345'],
            ['356789101234599', '356789101234599'],
        ] as $imeis) {
            Livewire::test(CreateCelular::class)
                ->fillForm(['marca' => 'Apple', 'imeis' => $imeis])
                ->call('create')
                ->assertHasFormErrors(['imeis']);
        }

        $this->assertSame(0, Celular::query()->count());
    }

    public function test_un_imei_no_puede_estar_en_otro_celular_pero_si_en_el_propio_al_editar(): void
    {
        $existente = Celular::factory()->create(['imeis' => ['356789101234581', '356789101234599']]);

        Livewire::test(CreateCelular::class)
            ->fillForm(['marca' => 'Xiaomi', 'imeis' => ['356789101234599']])
            ->call('create')
            ->assertHasFormErrors(['imeis']);

        Livewire::test(EditCelular::class, ['record' => $existente->getKey()])
            ->fillForm(['modelo' => 'Editado'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Editado', $existente->fresh()->modelo);
    }

    public function test_la_base_de_datos_no_admite_la_misma_lista_de_imei_en_otro_orden(): void
    {
        Celular::factory()->create(['imeis' => ['356789101234581', '356789101234599']]);

        $this->expectException(UniqueConstraintViolationException::class);

        Celular::factory()->create(['imeis' => ['356789101234599', '356789101234581']]);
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

    public function test_eliminar_un_usuario_no_borra_sus_asignaciones_de_celular(): void
    {
        $asignacion = AsigCelular::factory()->create();

        $asignacion->usuario->delete();

        $this->assertModelExists($asignacion);
    }
}

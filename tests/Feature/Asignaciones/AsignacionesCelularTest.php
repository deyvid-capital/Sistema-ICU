<?php

namespace Tests\Feature\Asignaciones;

use App\Enums\OrigenRecepcion;
use App\Models\AsigCelular;
use App\Models\Celular;
use App\Models\EntregaCelular;
use App\Models\RecepcionCelular;
use App\Models\User;
use App\Services\Asignaciones\AsignacionesCelular;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Reglas del flujo Entrega → Recepción de celulares (las mismas que en equipos).
 */
class AsignacionesCelularTest extends TestCase
{
    use RefreshDatabase;

    private function gestor(): AsignacionesCelular
    {
        return app(AsignacionesCelular::class);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function entregar(?Celular $celular = null, array $datos = []): EntregaCelular
    {
        return $this->gestor()->entregar(
            ($celular ?? Celular::factory()->create())->id,
            User::factory()->create()->id,
            ['fecha' => now()->subDays(10)->toDateString(), ...$datos],
        );
    }

    public function test_entrega_y_recepcion_fijan_las_fechas_de_alta_y_baja(): void
    {
        $entrega = $this->entregar(datos: ['fecha' => now()->subDays(8)->toDateString(), 'observaciones' => 'Con cargador']);

        $this->assertSame(now()->subDays(8)->toDateString(), $entrega->asignacion->fecha_inicio->toDateString());

        $recepcion = $this->gestor()->recibir($entrega->asignacion, [
            'fecha' => now()->subDays(1)->toDateString(),
            'nota' => 'Devuelto sin daños',
        ]);

        $this->assertSame(now()->subDays(1)->toDateString(), $entrega->asignacion->fresh()->fecha_fin->toDateString());
        $this->assertSame('Devuelto sin daños', $recepcion->nota);
        $this->assertSame(OrigenRecepcion::Manual, $recepcion->origen);
    }

    public function test_no_se_entrega_un_celular_ya_entregado(): void
    {
        $celular = Celular::factory()->create();
        $this->entregar($celular);

        $this->expectException(ValidationException::class);

        $this->entregar($celular);
    }

    public function test_la_recepcion_no_puede_ser_anterior_a_la_entrega_ni_futura(): void
    {
        $entrega = $this->entregar(datos: ['fecha' => now()->subDays(5)->toDateString()]);

        foreach ([now()->subDays(6), now()->addDay()] as $fecha) {
            try {
                $this->gestor()->recibir($entrega->asignacion, ['fecha' => $fecha->toDateString()]);
                $this->fail('Se esperaba un error de validación.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('fecha', $exception->errors());
            }
        }

        $this->assertSame(0, RecepcionCelular::query()->count());
    }

    public function test_el_cierre_automatico_guarda_la_observacion_en_la_nota(): void
    {
        $entrega = $this->entregar();

        $recepcion = $this->gestor()->cerrarAutomaticamente($entrega->asignacion, now(), OrigenRecepcion::UsuarioEliminado);

        $this->assertSame(OrigenRecepcion::UsuarioEliminado, $recepcion->origen);
        $this->assertSame(OrigenRecepcion::UsuarioEliminado->getLabel().'.', $recepcion->nota);
    }

    public function test_al_eliminar_al_usuario_se_reciben_sus_celulares(): void
    {
        $entrega = $this->entregar();
        $usuario = $entrega->asignacion->usuario;

        $usuario->delete();

        $recepcion = $entrega->asignacion->fresh()->recepcion;
        $this->assertNotNull($recepcion);
        $this->assertSame(OrigenRecepcion::UsuarioEliminado, $recepcion->origen);
    }

    public function test_eliminar_la_entrega_borra_la_asignacion(): void
    {
        $entrega = $this->entregar();

        $this->gestor()->eliminarEntrega($entrega);

        $this->assertSame(0, AsigCelular::query()->count());
    }

    public function test_la_base_de_datos_impide_dos_entregas_por_asignacion(): void
    {
        $entrega = $this->entregar();

        $this->expectException(QueryException::class);

        EntregaCelular::factory()->create(['asignacion_id' => $entrega->asignacion_id]);
    }
}

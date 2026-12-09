<?php

namespace Tests\Feature\Asignaciones;

use App\Enums\AccesorioEquipo;
use App\Enums\EstadoEquipo;
use App\Enums\EstadoFirmaOrigen;
use App\Enums\OrigenRecepcion;
use App\Models\AsignacionEquipo;
use App\Models\EntregaEquipo;
use App\Models\Equipo;
use App\Models\Movimiento;
use App\Models\PdfEquipo;
use App\Models\RecepcionEquipo;
use App\Models\User;
use App\Services\Asignaciones\AsignacionesEquipo;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Reglas del flujo Entrega → Recepción de equipos.
 */
class AsignacionesEquipoTest extends TestCase
{
    use RefreshDatabase;

    private function gestor(): AsignacionesEquipo
    {
        return app(AsignacionesEquipo::class);
    }

    private function equipoLibre(): Equipo
    {
        return Equipo::factory()->create(['estado' => EstadoEquipo::SinAsignar]);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function entregar(?Equipo $equipo = null, ?User $usuario = null, array $datos = []): EntregaEquipo
    {
        return $this->gestor()->entregar(
            ($equipo ?? $this->equipoLibre())->service_tag,
            ($usuario ?? User::factory()->create())->id,
            ['fecha' => now()->subDays(10)->toDateString(), ...$datos],
        );
    }

    /**
     * @param  callable(): mixed  $operacion
     */
    private function assertFallaEn(string $campo, callable $operacion): void
    {
        try {
            $operacion();
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($campo, $exception->errors(), json_encode($exception->errors()));

            return;
        }

        $this->fail("Se esperaba un error de validación en «{$campo}».");
    }

    public function test_la_entrega_abre_la_asignacion_con_la_misma_fecha(): void
    {
        $equipo = $this->equipoLibre();
        $usuario = User::factory()->create();

        $entrega = $this->entregar($equipo, $usuario, [
            'fecha' => '2026-03-02',
            'accesorios' => [AccesorioEquipo::Mouse->value],
            'observaciones' => 'Con funda',
        ]);

        $asignacion = $entrega->asignacion;

        $this->assertSame($equipo->service_tag, $asignacion->service_tag);
        $this->assertSame($usuario->id, $asignacion->usuario_id);
        $this->assertSame('2026-03-02', $asignacion->fecha_inicio->toDateString());
        $this->assertSame('2026-03-02', $entrega->fecha->toDateString());
        $this->assertNull($asignacion->fecha_fin);
        $this->assertSame(['mouse'], $entrega->accesorios);
        $this->assertMatchesRegularExpression('/^\d{3}-2026$/', $entrega->numero);
        $this->assertSame(EstadoEquipo::Asignado, $equipo->fresh()->estado);
    }

    public function test_la_recepcion_cierra_la_asignacion_con_la_misma_fecha_y_libera_el_equipo(): void
    {
        $equipo = $this->equipoLibre();
        $entrega = $this->entregar($equipo, datos: ['fecha' => now()->subDays(10)->toDateString()]);

        $recepcion = $this->gestor()->recibir($entrega->asignacion, ['fecha' => now()->subDays(2)->toDateString()]);

        $this->assertSame(now()->subDays(2)->toDateString(), $entrega->asignacion->fresh()->fecha_fin->toDateString());
        $this->assertSame(OrigenRecepcion::Manual, $recepcion->origen);
        $this->assertSame(EstadoEquipo::SinAsignar, $equipo->fresh()->estado);
    }

    public function test_corregir_las_fechas_mueve_las_fechas_de_alta_y_baja(): void
    {
        $entrega = $this->entregar(datos: ['fecha' => now()->subDays(20)->toDateString()]);
        $recepcion = $this->gestor()->recibir($entrega->asignacion, ['fecha' => now()->subDays(5)->toDateString()]);

        $this->gestor()->actualizarEntrega($entrega, ['fecha' => now()->subDays(18)->toDateString()]);
        $this->gestor()->actualizarRecepcion($recepcion, ['fecha' => now()->subDays(4)->toDateString()]);

        $asignacion = $entrega->asignacion->fresh();
        $this->assertSame(now()->subDays(18)->toDateString(), $asignacion->fecha_inicio->toDateString());
        $this->assertSame(now()->subDays(4)->toDateString(), $asignacion->fecha_fin->toDateString());
    }

    public function test_no_se_entrega_un_equipo_que_ya_esta_entregado(): void
    {
        $equipo = $this->equipoLibre();
        $this->entregar($equipo);

        $this->assertFallaEn('service_tag', fn () => $this->entregar($equipo));
        $this->assertSame(1, AsignacionEquipo::query()->count());
    }

    public function test_no_se_entrega_un_equipo_en_mantenimiento_ni_en_la_papelera(): void
    {
        $enMantenimiento = Equipo::factory()->create(['estado' => EstadoEquipo::EnMantenimiento]);
        $this->assertFallaEn('service_tag', fn () => $this->entregar($enMantenimiento));

        $eliminado = $this->equipoLibre();
        $eliminado->delete();
        $this->assertFallaEn('service_tag', fn () => $this->entregar($eliminado));
    }

    public function test_no_se_entrega_a_un_usuario_dado_de_baja_ni_en_la_papelera(): void
    {
        $deBaja = User::factory()->create();
        Movimiento::withoutEvents(fn () => Movimiento::query()->create([
            'usuario_id' => $deBaja->id,
            'tipo' => 'Baja',
            'fecha' => now()->subMonth()->toDateString(),
        ]));
        $this->assertFallaEn('usuario_id', fn () => $this->entregar(usuario: $deBaja));

        $eliminado = User::factory()->create();
        $eliminado->delete();
        $this->assertFallaEn('usuario_id', fn () => $this->entregar(usuario: $eliminado));
    }

    public function test_las_fechas_no_pueden_ser_futuras(): void
    {
        $this->assertFallaEn('fecha', fn () => $this->entregar(datos: ['fecha' => now()->addDay()->toDateString()]));

        $entrega = $this->entregar();
        $this->assertFallaEn('fecha', fn () => $this->gestor()->recibir($entrega->asignacion, ['fecha' => now()->addDay()->toDateString()]));
    }

    public function test_la_recepcion_no_puede_ser_anterior_a_la_entrega(): void
    {
        $entrega = $this->entregar(datos: ['fecha' => now()->subDays(5)->toDateString()]);

        $this->assertFallaEn('fecha', fn () => $this->gestor()->recibir($entrega->asignacion, ['fecha' => now()->subDays(6)->toDateString()]));
        $this->assertNull($entrega->asignacion->fresh()->fecha_fin);
    }

    public function test_la_recepcion_puede_ser_el_mismo_dia_de_la_entrega(): void
    {
        $entrega = $this->entregar(datos: ['fecha' => now()->toDateString()]);

        $this->gestor()->recibir($entrega->asignacion, ['fecha' => now()->toDateString()]);

        $this->assertSame(now()->toDateString(), $entrega->asignacion->fresh()->fecha_fin->toDateString());
    }

    public function test_corregir_la_entrega_despues_de_su_recepcion_falla(): void
    {
        $entrega = $this->entregar(datos: ['fecha' => now()->subDays(10)->toDateString()]);
        $this->gestor()->recibir($entrega->asignacion, ['fecha' => now()->subDays(5)->toDateString()]);

        $this->assertFallaEn('fecha', fn () => $this->gestor()->actualizarEntrega($entrega, ['fecha' => now()->subDays(3)->toDateString()]));
    }

    public function test_una_entrega_nueva_no_pisa_el_periodo_anterior_del_equipo(): void
    {
        $equipo = $this->equipoLibre();
        $entrega = $this->entregar($equipo, datos: ['fecha' => now()->subDays(20)->toDateString()]);
        $this->gestor()->recibir($entrega->asignacion, ['fecha' => now()->subDays(10)->toDateString()]);

        $this->assertFallaEn('fecha', fn () => $this->entregar($equipo, datos: ['fecha' => now()->subDays(12)->toDateString()]));

        $nueva = $this->entregar($equipo, datos: ['fecha' => now()->subDays(10)->toDateString()]);
        $this->assertNull($nueva->asignacion->fecha_fin);
    }

    public function test_una_entrega_solo_tiene_una_recepcion(): void
    {
        $entrega = $this->entregar();
        $this->gestor()->recibir($entrega->asignacion, ['fecha' => now()->toDateString()]);

        $this->assertFallaEn('asignacion_id', fn () => $this->gestor()->recibir($entrega->asignacion, ['fecha' => now()->toDateString()]));
        $this->assertSame(1, RecepcionEquipo::query()->count());
    }

    public function test_eliminar_la_entrega_borra_la_asignacion_y_libera_el_equipo(): void
    {
        $equipo = $this->equipoLibre();
        $entrega = $this->entregar($equipo);

        $this->gestor()->eliminarEntrega($entrega);

        $this->assertSame(0, AsignacionEquipo::query()->count());
        $this->assertSame(0, EntregaEquipo::query()->count());
        $this->assertSame(EstadoEquipo::SinAsignar, $equipo->fresh()->estado);
    }

    public function test_no_se_elimina_una_entrega_que_ya_tiene_recepcion(): void
    {
        $entrega = $this->entregar();
        $this->gestor()->recibir($entrega->asignacion, ['fecha' => now()->toDateString()]);

        $this->assertFallaEn('entrega', fn () => $this->gestor()->eliminarEntrega($entrega));
    }

    public function test_eliminar_la_recepcion_reabre_la_entrega(): void
    {
        $equipo = $this->equipoLibre();
        $entrega = $this->entregar($equipo);
        $recepcion = $this->gestor()->recibir($entrega->asignacion, ['fecha' => now()->toDateString()]);

        $this->gestor()->eliminarRecepcion($recepcion);

        $this->assertNull($entrega->asignacion->fresh()->fecha_fin);
        $this->assertSame(EstadoEquipo::Asignado, $equipo->fresh()->estado);
    }

    public function test_no_se_reabre_una_entrega_si_el_equipo_ya_se_entrego_a_otra_persona(): void
    {
        $equipo = $this->equipoLibre();
        $entrega = $this->entregar($equipo, datos: ['fecha' => now()->subDays(10)->toDateString()]);
        $recepcion = $this->gestor()->recibir($entrega->asignacion, ['fecha' => now()->subDays(5)->toDateString()]);
        $this->entregar($equipo, datos: ['fecha' => now()->subDays(4)->toDateString()]);

        $this->assertFallaEn('recepcion', fn () => $this->gestor()->eliminarRecepcion($recepcion));
    }

    public function test_un_documento_con_pdf_firmado_no_se_modifica_ni_se_elimina(): void
    {
        $entrega = $this->entregar();
        PdfEquipo::factory()->create([
            'documento_type' => EntregaEquipo::class,
            'documento_id' => $entrega->id,
            'estado_firma' => EstadoFirmaOrigen::Firmado,
        ]);

        $this->assertTrue($entrega->estaBloqueadoPorFirma());
        $this->assertFallaEn('documento', fn () => $this->gestor()->actualizarEntrega($entrega, ['observaciones' => 'Cambio']));
        $this->assertFallaEn('documento', fn () => $this->gestor()->eliminarEntrega($entrega));
    }

    public function test_el_cierre_automatico_crea_la_recepcion_sin_fechas_futuras_ni_anteriores_a_la_entrega(): void
    {
        $entrega = $this->entregar(datos: ['fecha' => now()->subDays(3)->toDateString()]);

        $recepcion = $this->gestor()->cerrarAutomaticamente($entrega->asignacion, now()->subMonth(), OrigenRecepcion::BajaColaborador);

        $this->assertSame(now()->subDays(3)->toDateString(), $recepcion->fecha->toDateString());
        $this->assertSame(OrigenRecepcion::BajaColaborador, $recepcion->origen);
        $this->assertSame($recepcion->fecha->toDateString(), $entrega->asignacion->fresh()->fecha_fin->toDateString());

        $otra = $this->entregar(datos: ['fecha' => now()->subDays(3)->toDateString()]);
        $futura = $this->gestor()->cerrarAutomaticamente($otra->asignacion, now()->addMonth(), OrigenRecepcion::BajaColaborador);
        $this->assertSame(now()->toDateString(), $futura->fecha->toDateString());
    }

    public function test_la_recepcion_avisa_los_accesorios_que_no_se_devolvieron(): void
    {
        $entrega = $this->entregar(datos: ['accesorios' => ['mouse', 'cooler']]);

        $recepcion = $this->gestor()->recibir($entrega->asignacion, [
            'fecha' => now()->toDateString(),
            'accesorios' => ['mouse'],
        ]);

        $this->assertSame([AccesorioEquipo::Cooler], $recepcion->accesoriosFaltantes());
    }

    public function test_la_base_de_datos_impide_dos_asignaciones_activas_del_mismo_equipo(): void
    {
        $equipo = $this->equipoLibre();
        AsignacionEquipo::factory()->create(['service_tag' => $equipo->service_tag]);

        $this->expectException(QueryException::class);

        AsignacionEquipo::factory()->create(['service_tag' => $equipo->service_tag]);
    }

    public function test_la_base_de_datos_impide_fechas_invertidas(): void
    {
        $this->expectException(QueryException::class);

        AsignacionEquipo::factory()->create([
            'fecha_inicio' => '2026-05-10',
            'fecha_fin' => '2026-05-01',
        ]);
    }
}

<?php

namespace Tests\Unit\Pdf;

use App\Enums\EquipoFormularioPdfTipo;
use App\Exceptions\EquipoFormularioPdfException;
use App\Models\AsignacionEquipo;
use App\Models\EntregaEquipo;
use App\Models\Equipo;
use App\Models\NotaSalidaEquipo;
use App\Models\PersonalExternoSoporteTecnico;
use App\Models\User;
use App\Services\Pdf\EquipoFormularioPdfValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipoFormularioPdfValidatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_fails_when_entrega_has_no_numero(): void
    {
        $asignacion = AsignacionEquipo::factory()->create([
            'service_tag' => Equipo::factory(),
            'usuario_id' => User::factory(),
            'fecha_fin' => null,
        ]);

        $entrega = EntregaEquipo::factory()->create([
            'asignacion_id' => $asignacion->id,
            'fecha' => now()->toDateString(),
        ]);

        // La base exige el número; se simula un registro en memoria sin él.
        $entrega->numero = null;

        $this->expectException(EquipoFormularioPdfException::class);

        app(EquipoFormularioPdfValidator::class)->validate($entrega, EquipoFormularioPdfTipo::Entrega);
    }

    /**
     * Las asignaciones ya no tienen papelera; lo que puede quedar eliminado es
     * el equipo.
     */
    public function test_it_fails_when_equipo_is_trashed(): void
    {
        $asignacion = AsignacionEquipo::factory()->create([
            'service_tag' => Equipo::factory(),
            'usuario_id' => User::factory(),
            'fecha_fin' => null,
        ]);

        $entrega = EntregaEquipo::factory()->create([
            'asignacion_id' => $asignacion->id,
        ]);

        $asignacion->equipo->delete();

        try {
            app(EquipoFormularioPdfValidator::class)->validate($entrega->fresh(), EquipoFormularioPdfTipo::Entrega);
            $this->fail('Expected validation exception.');
        } catch (EquipoFormularioPdfException $exception) {
            $this->assertNotEmpty($exception->errors);
            $this->assertTrue(
                collect($exception->errors)->contains(fn (string $error): bool => str_contains($error, 'equipo')),
            );
        }
    }

    public function test_it_passes_for_valid_nota_salida(): void
    {
        $nota = NotaSalidaEquipo::factory()->create([
            'equipo_id' => Equipo::factory(),
            'personal_externo_soporte_id' => PersonalExternoSoporteTecnico::factory(),
        ]);

        $errors = app(EquipoFormularioPdfValidator::class)->validate($nota, EquipoFormularioPdfTipo::NotaSalida);

        $this->assertSame([], $errors);
    }
}

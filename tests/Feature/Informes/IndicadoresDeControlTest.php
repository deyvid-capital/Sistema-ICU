<?php

namespace Tests\Feature\Informes;

use App\Enums\EstadoEquipo;
use App\Models\Equipo;
use App\Models\Licencia;
use App\Models\LicenciaUsuario;
use App\Models\Movimiento;
use App\Models\SoftwareExc;
use App\Models\User;
use App\Support\Informes\IndicadoresDeControl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Informes\Concerns\PreparaInformes;
use Tests\TestCase;

class IndicadoresDeControlTest extends TestCase
{
    use PreparaInformes;
    use RefreshDatabase;

    private function indicadores(): IndicadoresDeControl
    {
        return app(IndicadoresDeControl::class);
    }

    private function reingreso(): User
    {
        $persona = $this->personaDeBaja();
        Movimiento::factory()->alta()->create(['usuario_id' => $persona->id, 'fecha' => today()]);

        return $persona;
    }

    public function test_licencias_de_personas_de_baja(): void
    {
        $this->assertSame(0, $this->indicadores()->licenciasDePersonasDeBaja());

        $licencia = Licencia::factory()->create();
        LicenciaUsuario::factory()->create(['usuario_id' => $this->personaDeBaja()->id, 'licencia_id' => $licencia->id, 'estado' => true]);
        LicenciaUsuario::factory()->create(['usuario_id' => $this->personaDeBaja()->id, 'licencia_id' => $licencia->id, 'estado' => false]);
        LicenciaUsuario::factory()->create(['usuario_id' => $this->reingreso()->id, 'licencia_id' => $licencia->id, 'estado' => true]);
        LicenciaUsuario::factory()->create(['usuario_id' => $this->personaDeBaja()->id, 'licencia_id' => $licencia->id, 'estado' => true])->delete();

        $this->assertSame(1, $this->indicadores()->licenciasDePersonasDeBaja());
    }

    public function test_excepciones_pendientes(): void
    {
        $this->assertSame(0, $this->indicadores()->excepcionesPendientes());

        SoftwareExc::factory()->create();
        SoftwareExc::factory()->aprobada()->create();
        SoftwareExc::factory()->rechazada()->create();
        SoftwareExc::factory()->create()->delete();

        $this->assertSame(1, $this->indicadores()->excepcionesPendientes());
    }

    public function test_equipos_en_uso_con_garantia_vencida(): void
    {
        $this->assertSame(0, $this->indicadores()->equiposConGarantiaVencida());

        Equipo::factory()->create(['estado' => EstadoEquipo::Asignado, 'venc_garantia' => today()->subDay()]);
        Equipo::factory()->create(['estado' => EstadoEquipo::Asignado, 'venc_garantia' => today()]);
        Equipo::factory()->create(['estado' => EstadoEquipo::Resguardo, 'venc_garantia' => today()->subYear()]);
        Equipo::factory()->create(['estado' => EstadoEquipo::Asignado, 'venc_garantia' => null]);
        Equipo::factory()->create(['estado' => EstadoEquipo::Asignado, 'venc_garantia' => today()->subDay()])->delete();

        $this->assertSame(1, $this->indicadores()->equiposConGarantiaVencida());
    }
}

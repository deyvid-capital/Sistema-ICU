<?php

namespace Tests\Feature\Notifications;

use App\Models\Software;
use App\Models\SoftwareExc;
use App\Models\User;
use App\Notifications\CriticalEventNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AvisoFinExcepcionSoftwareTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-15 09:00', 'America/La_Paz'));

        $this->admin = User::factory()->conRol()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_avisa_a_los_administradores_cuando_una_excepcion_aprobada_llega_a_su_fin(): void
    {
        $usuario = User::factory()->create(['name' => 'Ana Rojas']);
        $software = Software::factory()->create(['nombre_software' => 'AnyDesk']);
        $excepcion = $this->excepcion([
            'usuario_id' => $usuario->id,
            'software_id' => $software->id_software,
            'fecha_fin' => '2026-12-15',
        ]);

        $this->correrAviso();

        Notification::assertSentTo(
            $this->admin,
            CriticalEventNotification::class,
            fn (CriticalEventNotification $aviso, array $canales): bool => $aviso->title === 'Terminó una excepción de software'
                && str_contains($aviso->body, '«AnyDesk» para Ana Rojas')
                && str_contains($aviso->body, '15/12/2026')
                && in_array('mail', $canales, true),
        );
        $this->assertNotNull($excepcion->fresh()->aviso_fin_enviado_at);
    }

    public function test_avisa_las_vencidas_que_no_se_avisaron(): void
    {
        $this->excepcion(['fecha_fin' => '2026-12-01']);

        $this->correrAviso();

        Notification::assertSentToTimes($this->admin, CriticalEventNotification::class, 1);
    }

    public function test_no_avisa_antes_de_tiempo_ni_sin_fecha_de_fin(): void
    {
        $this->excepcion(['fecha_fin' => '2026-12-16']);
        $this->excepcion(['fecha_fin' => null]);

        $this->correrAviso();

        Notification::assertNothingSent();
    }

    public function test_no_avisa_las_pendientes_rechazadas_ni_eliminadas(): void
    {
        SoftwareExc::factory()->create(['fecha_inicio' => '2026-11-01', 'fecha_fin' => '2026-12-15']);
        SoftwareExc::factory()->rechazada()->create(['fecha_inicio' => '2026-11-01', 'fecha_fin' => '2026-12-15']);
        $eliminada = $this->excepcion(['fecha_fin' => '2026-12-15']);
        $eliminada->delete();

        $this->correrAviso();

        Notification::assertNothingSent();
        $this->assertSame('Cancelado (la excepción está eliminada)', SoftwareExc::withTrashed()->find($eliminada->id)->estadoAvisoDeFin());
    }

    public function test_avisa_una_sola_vez(): void
    {
        $this->excepcion(['fecha_fin' => '2026-12-15']);

        $this->correrAviso();
        $this->correrAviso(limpiar: false);

        Notification::assertSentToTimes($this->admin, CriticalEventNotification::class, 1);
    }

    public function test_cambiar_la_fecha_de_fin_vuelve_a_programar_el_aviso(): void
    {
        $excepcion = $this->excepcion(['fecha_fin' => '2026-12-15']);

        $this->correrAviso();

        $excepcion->refresh()->update(['fecha_fin' => '2026-12-20']);
        $this->assertSame('Programado para el 20/12/2026', $excepcion->fresh()->estadoAvisoDeFin());

        // El 15 ya no se vuelve a avisar: la fecha nueva todavía no llega.
        $this->correrAviso();
        Notification::assertNothingSent();

        Carbon::setTestNow(Carbon::parse('2026-12-20 08:00', 'America/La_Paz'));
        $this->correrAviso();

        Notification::assertSentToTimes($this->admin, CriticalEventNotification::class, 1);
    }

    public function test_el_scheduler_programa_el_aviso(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('excepciones-software:avisar-fin')
            ->assertSuccessful();
    }

    /**
     * Crear o aprobar una excepción ya dispara otros avisos (p. ej. al aprobador);
     * se limpian para contar solo los avisos de fin.
     */
    private function correrAviso(bool $limpiar = true): void
    {
        if ($limpiar) {
            Notification::fake();
        }

        $this->artisan('excepciones-software:avisar-fin')->assertSuccessful();
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function excepcion(array $datos): SoftwareExc
    {
        return SoftwareExc::factory()->aprobada()->create([
            'fecha_inicio' => '2026-11-01',
            ...$datos,
        ]);
    }
}

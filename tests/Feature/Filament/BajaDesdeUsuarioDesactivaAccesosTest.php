<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Movimientos\MovimientoResource;
use App\Filament\Resources\Movimientos\Pages\CreateMovimiento;
use App\Filament\Resources\Movimientos\Pages\EditMovimiento;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\Area;
use App\Models\AsignacionEquipo;
use App\Models\Cargo;
use App\Models\Movimiento;
use App\Models\SoftwareUsuario;
use App\Models\User;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\Notification;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BajaDesdeUsuarioDesactivaAccesosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        UserResource::skipAuthorization();
        MovimientoResource::skipAuthorization();

        $this->actingAs(User::factory()->create());
    }

    /**
     * Cuenta las notificaciones enviadas con ese título. assertNotified() solo dice
     * si hubo al menos una; aquí importa que sea exactamente una. Se leen del buzón
     * de Filament (caché por sesión), igual que hace assertNotified().
     */
    private function notificacionesConTitulo(string $titulo): int
    {
        app(NotificationMailbox::class)->flush();

        $componente = new Notifications;
        $componente->mount();
        $componente->pullNotificationsFromSession();

        return $componente->notifications
            ->filter(fn (Notification $notificacion): bool => $notificacion->getTitle() === $titulo)
            ->count();
    }

    /**
     * @return array{0: User, 1: Cargo, 2: SoftwareUsuario}
     */
    private function colaboradorDeAlta(): array
    {
        $area = Area::factory()->create();
        $cargo = Cargo::factory()->create(['area_id' => $area->id_area]);
        $colaborador = User::factory()->create([
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
            'id_area' => $area->id_area,
            'id_cargo' => $cargo->id_cargo,
        ]);

        Movimiento::factory()->alta()->create([
            'usuario_id' => $colaborador->id,
            'cargo_id' => $cargo->id_cargo,
            'fecha' => '2026-01-10',
        ]);

        $acceso = SoftwareUsuario::factory()->create([
            'usuario_id' => $colaborador->id,
            'estado' => true,
        ]);

        return [$colaborador, $cargo, $acceso];
    }

    public function test_guardar_el_usuario_no_da_de_baja_ni_desactiva_los_accesos(): void
    {
        [$colaborador, , $acceso] = $this->colaboradorDeAlta();

        $asignacion = AsignacionEquipo::factory()->create([
            'usuario_id' => $colaborador->id,
            'fecha_inicio' => '2026-01-10',
            'fecha_fin' => null,
        ]);

        // La baja ya no se hace desde el formulario del usuario: solo en Movimientos.
        Livewire::test(EditUser::class, ['record' => $colaborador->id])
            ->set('data.movimientoActual', false)
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($colaborador->refresh()->estaDeAlta());
        $this->assertTrue($acceso->refresh()->estado);
        $this->assertNull($asignacion->refresh()->fecha_fin);
    }

    public function test_crear_un_movimiento_de_baja_desactiva_los_accesos(): void
    {
        [$colaborador, $cargo, $acceso] = $this->colaboradorDeAlta();

        Livewire::test(CreateMovimiento::class)
            ->fillForm([
                'usuario_id' => $colaborador->id,
                'tipo' => 'Baja',
                'fecha' => '2026-04-30',
                'cargo_id' => $cargo->id_cargo,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertFalse($acceso->refresh()->estado);
        $this->assertSame(
            1,
            $this->notificacionesConTitulo('Baja procesada'),
            'Se esperaba una única notificación resumen de la baja.',
        );
    }

    public function test_editar_un_movimiento_de_alta_a_baja_desactiva_los_accesos(): void
    {
        [$colaborador, $cargo, $acceso] = $this->colaboradorDeAlta();

        $movimiento = Movimiento::factory()->alta()->create([
            'usuario_id' => $colaborador->id,
            'cargo_id' => $cargo->id_cargo,
            'fecha' => '2026-04-30',
        ]);

        Livewire::test(EditMovimiento::class, ['record' => $movimiento->id])
            ->fillForm(['tipo' => 'Baja'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse($acceso->refresh()->estado);
    }

    public function test_un_alta_no_desactiva_nada(): void
    {
        $area = Area::factory()->create();
        $cargo = Cargo::factory()->create(['area_id' => $area->id_area]);
        $colaborador = User::factory()->create([
            'id_area' => $area->id_area,
            'id_cargo' => $cargo->id_cargo,
        ]);
        $acceso = SoftwareUsuario::factory()->create([
            'usuario_id' => $colaborador->id,
            'estado' => true,
        ]);

        Livewire::test(CreateMovimiento::class)
            ->fillForm([
                'usuario_id' => $colaborador->id,
                'tipo' => 'Alta',
                'fecha' => '2026-01-10',
                'cargo_id' => $cargo->id_cargo,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue($acceso->refresh()->estado);
    }
}

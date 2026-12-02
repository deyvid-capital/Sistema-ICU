<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Equipos\EquipoResource;
use App\Filament\Resources\Equipos\Pages\ViewEquipo;
use App\Filament\Resources\ReciboEquipos\Pages\EditReciboEquipo;
use App\Filament\Resources\ReciboEquipos\ReciboEquipoResource;
use App\Filament\Resources\ReciboEquipos\Schemas\ReciboEquipoForm;
use App\Models\Equipo;
use App\Models\ReciboEquipo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ReciboEquipoEquiposTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ReciboEquipoResource::skipAuthorization();
        EquipoResource::skipAuthorization();
        Gate::before(fn (): bool => true);

        $this->actingAs(User::factory()->create());
    }

    public function test_no_permite_tomar_un_equipo_que_ya_tiene_otro_recibo(): void
    {
        $otroRecibo = ReciboEquipo::factory()->create();
        $ocupado = Equipo::factory()->create(['recibo_equipo_id' => $otroRecibo->id]);
        $recibo = ReciboEquipo::factory()->create();

        Livewire::test(EditReciboEquipo::class, ['record' => $recibo->getKey()])
            ->fillForm(['equipos' => [$ocupado->service_tag]])
            ->call('save')
            ->assertHasFormErrors(['equipos']);

        $this->assertSame($otroRecibo->id, $ocupado->fresh()->recibo_equipo_id);
    }

    public function test_sincronizar_deja_el_cambio_en_el_registro_de_actividad_del_equipo(): void
    {
        $recibo = ReciboEquipo::factory()->create();
        $sale = Equipo::factory()->create(['recibo_equipo_id' => $recibo->id]);
        $entra = Equipo::factory()->create();

        ReciboEquipoForm::syncEquipos($recibo, [$entra->service_tag]);

        $this->assertNull($sale->fresh()->recibo_equipo_id);
        $this->assertSame($recibo->id, $entra->fresh()->recibo_equipo_id);

        foreach ([$sale, $entra] as $equipo) {
            $this->assertTrue(Activity::query()
                ->where('subject_type', Equipo::class)
                ->where('subject_id', $equipo->service_tag)
                ->where('event', 'updated')
                ->exists(), "Sin registro de actividad para {$equipo->service_tag}.");
        }
    }

    public function test_la_ficha_del_equipo_enlaza_su_recibo(): void
    {
        $recibo = ReciboEquipo::factory()->create(['fecha' => '2026-11-20']);
        $equipo = Equipo::factory()->create(['recibo_equipo_id' => $recibo->id]);

        Livewire::test(ViewEquipo::class, ['record' => $equipo->getKey()])
            ->assertSee('Recibo del 20/11/2026')
            ->assertSee(ReciboEquipoResource::getUrl('view', ['record' => $recibo]));
    }

    public function test_la_busqueda_global_encuentra_el_recibo_por_service_tag(): void
    {
        $this->assertContains('equipos.service_tag', ReciboEquipoResource::getGloballySearchableAttributes());
    }
}

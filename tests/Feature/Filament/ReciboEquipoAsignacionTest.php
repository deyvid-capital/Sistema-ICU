<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\ReciboEquipos\Pages\ListReciboEquipos;
use App\Filament\Resources\ReciboEquipos\ReciboEquipoResource;
use App\Filament\Resources\ReciboEquipos\Schemas\ReciboEquipoForm;
use App\Models\Equipo;
use App\Models\ReciboEquipo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ReciboEquipoAsignacionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ReciboEquipoResource::skipAuthorization();
        config(['app.env' => 'local']);
        Gate::before(fn () => true);

        $this->actingAs(User::factory()->create());
    }

    public function test_a_recibo_can_cover_multiple_equipos(): void
    {
        $equipoA = Equipo::factory()->create();
        $equipoB = Equipo::factory()->create();

        $recibo = ReciboEquipo::factory()->create([
            'fecha' => now()->toDateString(),
        ]);

        $equipoA->update(['recibo_equipo_id' => $recibo->id]);
        $equipoB->update(['recibo_equipo_id' => $recibo->id]);

        $this->assertSame(2, $recibo->equipos()->count());
        $this->assertTrue($equipoA->fresh()->recibo->is($recibo));
        $this->assertTrue($equipoB->fresh()->recibo->is($recibo));
    }

    public function test_sync_equipos_assigns_by_service_tag_not_id(): void
    {
        $equipoA = Equipo::factory()->create(['service_tag' => '15F41X2']);
        $equipoB = Equipo::factory()->create(['service_tag' => '2MV33B3']);
        $equipoC = Equipo::factory()->create(['service_tag' => '2F43Z93']);

        $recibo = ReciboEquipo::factory()->create();

        ReciboEquipoForm::syncEquipos($recibo, [
            $equipoA->service_tag,
            $equipoB->service_tag,
            $equipoC->service_tag,
        ]);

        $this->assertSame(3, $recibo->equipos()->count());
        $this->assertSame($recibo->id, $equipoA->fresh()->recibo_equipo_id);
        $this->assertSame($recibo->id, $equipoB->fresh()->recibo_equipo_id);
        $this->assertSame($recibo->id, $equipoC->fresh()->recibo_equipo_id);

        ReciboEquipoForm::syncEquipos($recibo, [$equipoA->service_tag]);

        $this->assertSame(1, $recibo->equipos()->count());
        $this->assertSame($recibo->id, $equipoA->fresh()->recibo_equipo_id);
        $this->assertNull($equipoB->fresh()->recibo_equipo_id);
        $this->assertNull($equipoC->fresh()->recibo_equipo_id);
    }

    public function test_pdf_preview_modal_is_available_from_the_standalone_recibo_resource(): void
    {
        Storage::fake('local');

        $path = 'recibo-equipos/recibo.pdf';
        Storage::disk('local')->put($path, 'contenido-pdf');

        $recibo = ReciboEquipo::factory()->create(['url' => $path]);

        Livewire::test(
            ListReciboEquipos::class,
        )->assertTableActionExists('viewDocument', record: $recibo);
    }
}

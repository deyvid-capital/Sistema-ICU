<?php

namespace Tests\Feature\Models;

use App\Enums\EquipoFormularioPdfTipo;
use App\Models\EntregaEquipo;
use App\Models\Firmante;
use App\Models\NotaSalidaEquipo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FormularioEquipoForceDeletesPdfDocumentsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Las entregas no tienen papelera: al eliminarlas se van sus PDF (registro y
     * archivo) y sus firmantes, de forma definitiva.
     */
    public function test_deleting_entrega_removes_pdf_records_files_and_firmantes(): void
    {
        Storage::fake('local');

        $path = 'pdf-equipos/entrega/FUE-002-2026.pdf';
        Storage::disk('local')->put($path, 'contenido-pdf');

        $entrega = EntregaEquipo::factory()->create(['numero' => '002-2026']);
        $pdf = $entrega->pdfs()->create([
            'nombre' => EquipoFormularioPdfTipo::Entrega->nombreOficial(),
            'fecha' => $entrega->fecha,
            'url' => $path,
        ]);
        $firmante = Firmante::query()->create([
            'usuario_id' => User::factory()->create()->getKey(),
            'fecha' => now(),
            'posicion' => 'izquierda',
            'documento_id' => $entrega->getKey(),
            'documento_type' => EntregaEquipo::class,
        ]);

        $entrega->delete();

        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseMissing('pdf_equipos', ['id' => $pdf->id]);
        $this->assertDatabaseMissing('firmantes', ['id' => $firmante->id]);
        $this->assertDatabaseMissing('entregas_equipos', ['id' => $entrega->id]);
    }

    public function test_force_deleting_nota_salida_removes_soft_deleted_pdfs_too(): void
    {
        Storage::fake('local');

        $path = 'pdf-equipos/nota-salida/NotaSalida-003-2026.pdf';
        Storage::disk('local')->put($path, 'contenido-pdf');

        $nota = NotaSalidaEquipo::factory()->create(['numero' => '003-2026']);
        $pdf = $nota->pdfs()->create([
            'nombre' => EquipoFormularioPdfTipo::NotaSalida->nombreOficial(),
            'fecha' => $nota->fecha,
            'url' => $path,
        ]);

        $pdf->delete();
        $this->assertTrue($pdf->trashed());
        Storage::disk('local')->assertExists($path);

        $nota->forceDelete();

        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseMissing('pdf_equipos', ['id' => $pdf->id]);
        $this->assertDatabaseMissing('notas_salida_equipos', ['id' => $nota->id]);
    }
}

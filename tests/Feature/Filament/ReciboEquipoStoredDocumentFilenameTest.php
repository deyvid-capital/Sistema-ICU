<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\ReciboEquipos\Schemas\ReciboEquipoForm;
use App\Models\Equipo;
use App\Models\ReciboEquipo;
use App\Models\User;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Mockery;
use Tests\TestCase;

class ReciboEquipoStoredDocumentFilenameTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.env' => 'local']);
        Gate::before(fn () => true);

        $this->actingAs(User::factory()->create());
    }

    public function test_build_stored_document_filename_uses_prefix_and_date(): void
    {
        $filename = ReciboEquipoForm::buildStoredDocumentFilename('2026-07-20', 'ST100001');

        $this->assertMatchesRegularExpression(
            '/^ST100001_2026-07-20_[a-z0-9]{6}\.pdf$/',
            $filename,
        );
    }

    public function test_resolve_filename_prefix_from_selected_equipos(): void
    {
        $get = Mockery::mock(Get::class);
        $get->shouldReceive('__invoke')->with('equipos')->andReturn(['ST100001', 'ST100002']);

        $this->assertSame(
            'ST100001',
            ReciboEquipoForm::resolveFilenamePrefix($get),
        );
    }

    public function test_resolve_filename_prefix_from_existing_recibo_record(): void
    {
        $recibo = ReciboEquipo::factory()->create();
        Equipo::factory()->create([
            'service_tag' => 'ST555555',
            'recibo_equipo_id' => $recibo->id,
        ]);

        $get = Mockery::mock(Get::class);
        $get->shouldReceive('__invoke')->with('equipos')->andReturn(null);

        $this->assertSame(
            'ST555555',
            ReciboEquipoForm::resolveFilenamePrefix($get, $recibo),
        );
    }
}

<?php

namespace Database\Factories;

use App\Enums\EstadoSincronizacionGraph;
use App\Enums\TipoSincronizacionGraph;
use App\Models\GraphSyncRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GraphSyncRun>
 */
class GraphSyncRunFactory extends Factory
{
    protected $model = GraphSyncRun::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $inicio = now()->subMinutes(5);

        return [
            'tipo' => TipoSincronizacionGraph::Completa,
            'estado' => EstadoSincronizacionGraph::Correcta,
            'programada' => false,
            'iniciada_en' => $inicio,
            'finalizada_en' => $inicio->copy()->addSeconds(40),
            'duracion_segundos' => 40,
            'catalogo_completo' => true,
            'usuarios_completos' => true,
            'contadores' => [],
        ];
    }

    public function enCurso(): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoSincronizacionGraph::EnCurso,
            'finalizada_en' => null,
            'duracion_segundos' => null,
        ]);
    }

    public function fallida(): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoSincronizacionGraph::Fallida,
            'error_codigo' => 'http_403',
            'error_resumen' => 'Microsoft Graph respondió 403.',
        ]);
    }
}

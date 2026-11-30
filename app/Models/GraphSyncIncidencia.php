<?php

namespace App\Models;

use App\Enums\GravedadIncidenciaGraph;
use App\Enums\TipoIncidenciaGraph;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Caso que una sincronización deja para el administrador (usuario sin ficha,
 * SKU con error, página fallida…). Nunca guarda tokens ni respuestas completas.
 *
 * @property array<string, mixed>|null $detalle
 */
class GraphSyncIncidencia extends Model
{
    protected $table = 'graph_sync_incidencias';

    protected $fillable = [
        'graph_sync_run_id',
        'gravedad',
        'tipo',
        'identificador',
        'mensaje',
        'detalle',
        'corrida_continuo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gravedad' => GravedadIncidenciaGraph::class,
            'tipo' => TipoIncidenciaGraph::class,
            'detalle' => 'array',
            'corrida_continuo' => 'boolean',
        ];
    }

    public function corrida(): BelongsTo
    {
        return $this->belongsTo(GraphSyncRun::class, 'graph_sync_run_id');
    }
}

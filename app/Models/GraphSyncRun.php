<?php

namespace App\Models;

use App\Enums\EstadoSincronizacionGraph;
use App\Enums\GravedadIncidenciaGraph;
use App\Enums\TipoSincronizacionGraph;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una ejecución de la sincronización de licencias con Microsoft Graph.
 *
 * @property array<string, int>|null $contadores
 */
class GraphSyncRun extends Model
{
    use HasFactory;

    /**
     * Contadores que se muestran al cerrar, agrupados como en la pantalla.
     *
     * @var array<string, array<string, string>>
     */
    public const CONTADORES = [
        'licencias' => [
            'licencias_leidas' => 'Leídas',
            'licencias_creadas' => 'Creadas',
            'licencias_actualizadas' => 'Actualizadas',
            'licencias_desactivadas' => 'Desactivadas',
            'licencias_con_aviso' => 'Con aviso',
        ],
        'usuarios' => [
            'usuarios_leidos' => 'Leídos',
            'usuarios_emparejados' => 'Emparejados',
            'usuarios_sin_ficha' => 'Sin ficha',
            'usuarios_omitidos' => 'Omitidos por error',
        ],
        'asignaciones' => [
            'asignaciones_creadas' => 'Creadas',
            'asignaciones_reactivadas' => 'Reactivadas',
            'asignaciones_desactivadas' => 'Desactivadas',
            'asignaciones_sin_cambio' => 'Sin cambio',
            'asignaciones_omitidas' => 'Omitidas',
        ],
    ];

    protected $fillable = [
        'tipo',
        'estado',
        'disparada_por_id',
        'programada',
        'iniciada_en',
        'finalizada_en',
        'duracion_segundos',
        'catalogo_completo',
        'usuarios_completos',
        'contadores',
        'error_codigo',
        'error_resumen',
        'request_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoSincronizacionGraph::class,
            'estado' => EstadoSincronizacionGraph::class,
            'programada' => 'boolean',
            'iniciada_en' => 'datetime',
            'finalizada_en' => 'datetime',
            'duracion_segundos' => 'integer',
            'catalogo_completo' => 'boolean',
            'usuarios_completos' => 'boolean',
            'contadores' => 'array',
        ];
    }

    public function disparadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disparada_por_id');
    }

    public function incidencias(): HasMany
    {
        return $this->hasMany(GraphSyncIncidencia::class);
    }

    /**
     * @param  Builder<GraphSyncRun>  $query
     */
    public function scopeEnCurso(Builder $query): void
    {
        $query->where('estado', EstadoSincronizacionGraph::EnCurso);
    }

    public function contador(string $clave): int
    {
        return (int) ($this->contadores[$clave] ?? 0);
    }

    public function tieneErrores(): bool
    {
        return $this->incidencias()->where('gravedad', GravedadIncidenciaGraph::Error)->exists();
    }

    public function estaEnCurso(): bool
    {
        return $this->estado === EstadoSincronizacionGraph::EnCurso;
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUsuario;
use App\Models\Concerns\GuardsAgainstTrashedRelations;
use App\Models\Concerns\LogsIcuActivity;
use App\Models\Concerns\PreventsForceDeleteWithDependents;
use Database\Factories\AsigCelularFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AsigCelular extends Model
{
    /** @use HasFactory<AsigCelularFactory> */
    use BelongsToUsuario;

    use GuardsAgainstTrashedRelations;
    use HasFactory;
    use LogsIcuActivity;
    use PreventsForceDeleteWithDependents;

    protected static array $trashGuardedRelations = ['usuario'];

    /**
     * Sin papelera: una asignación con entregas o recepciones no se elimina,
     * para no perder sus formularios ni sus PDF.
     */
    protected static array $forceDeleteGuardedRelations = ['entregas', 'recepciones'];

    protected $table = 'asignaciones_celulares';

    protected $fillable = [
        'celular_id',
        'usuario_id',
        'fecha_ini',
        'fecha_fin',
    ];

    protected function casts(): array
    {
        return [
            'fecha_ini' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    /**
     * Get the phone for the assignment.
     */
    public function celular(): BelongsTo
    {
        return $this->belongsTo(Celular::class, 'celular_id', 'id');
    }

    /**
     * Get the deliveries for the assignment.
     */
    public function entregas(): HasMany
    {
        return $this->hasMany(EntregaCelular::class, 'asignacion_cel_id');
    }

    /**
     * Get the receptions for the assignment.
     */
    public function recepciones(): HasMany
    {
        return $this->hasMany(RecepcionCelular::class, 'asignacion_cel_id');
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUsuario;
use App\Models\Concerns\EsAsignacionDeDispositivo;
use App\Models\Concerns\GuardsAgainstTrashedRelations;
use App\Models\Concerns\LogsIcuActivity;
use App\Models\Concerns\PreventsForceDeleteWithDependents;
use Database\Factories\AsigCelularFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Periodo en que un celular estuvo con un usuario. Registro interno: lo abre la
 * entrega y lo cierra la recepción (ver App\Services\Asignaciones).
 *
 * @property string $celular_id
 * @property string $usuario_id
 * @property Carbon $fecha_inicio
 * @property Carbon|null $fecha_fin
 */
class AsigCelular extends Model
{
    /** @use HasFactory<AsigCelularFactory> */
    use BelongsToUsuario;

    use EsAsignacionDeDispositivo;
    use GuardsAgainstTrashedRelations;
    use HasFactory;
    use LogsIcuActivity;
    use PreventsForceDeleteWithDependents;

    protected static array $trashGuardedRelations = ['usuario'];

    protected static array $forceDeleteGuardedRelations = ['entrega', 'recepcion'];

    protected $table = 'asignaciones_celulares';

    protected $fillable = [
        'celular_id',
        'usuario_id',
        'fecha_inicio',
        'fecha_fin',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    public function celular(): BelongsTo
    {
        return $this->belongsTo(Celular::class, 'celular_id', 'id');
    }

    public function dispositivo(): BelongsTo
    {
        return $this->celular();
    }

    public function entrega(): HasOne
    {
        return $this->hasOne(EntregaCelular::class, 'asignacion_id');
    }

    public function recepcion(): HasOne
    {
        return $this->hasOne(RecepcionCelular::class, 'asignacion_id');
    }
}

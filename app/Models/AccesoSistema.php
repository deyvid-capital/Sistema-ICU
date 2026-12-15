<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUsuario;
use App\Models\Concerns\GuardsAgainstTrashedRelations;
use App\Models\Concerns\LogsIcuActivity;
use App\Models\Concerns\TogglesEstadoOnSoftDelete;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccesoSistema extends Model
{
    use BelongsToUsuario;
    use GuardsAgainstTrashedRelations;
    use HasFactory;
    use LogsIcuActivity;
    use SoftDeletes;
    use TogglesEstadoOnSoftDelete;

    protected static array $trashGuardedRelations = ['usuario'];

    protected $table = 'accesos_sistemas';

    protected $fillable = [
        'usuario_id',
        'id_sistema',
        'usuario_sistema',
        'estado',
        'fecha_inicio',
        'fecha_fin',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'estado' => 'boolean',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    /**
     * Get the system for the access.
     */
    public function sistema(): BelongsTo
    {
        return $this->belongsTo(Sistema::class, 'id_sistema', 'id_sistema');
    }

    /**
     * Niveles del acceso. Puede tener varios (por ejemplo, varios roles en el tenant de Microsoft).
     */
    public function nivelesAcceso(): BelongsToMany
    {
        return $this->belongsToMany(NivelAcceso::class, 'acceso_sistema_nivel', 'acceso_sistema_id', 'nivel_acceso_id')
            ->orderBy('nombre');
    }

    /**
     * Niveles en una línea («Administrador, Exchange Administrador»), o null si no tiene.
     * Para tablas, informes y PDF; carga `nivelesAcceso` antes en los listados.
     */
    protected function nivelesTexto(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->nivelesAcceso->isEmpty()
            ? null
            : $this->nivelesAcceso->pluck('nombre')->implode(', '));
    }
}

<?php

namespace App\Models;

use App\Enums\EstadoCargador;
use App\Models\Concerns\LogsIcuActivity;
use App\Models\Concerns\PreventsForceDeleteWithDependents;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cargador extends Model
{
    use HasFactory;
    use LogsIcuActivity;
    use PreventsForceDeleteWithDependents;
    use SoftDeletes;

    protected static array $forceDeleteGuardedRelations = ['asignaciones'];

    protected $table = 'cargadores';

    protected $primaryKey = 'serial';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'serial',
        'marca',
        'modelo',
        'estado',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoCargador::class,
        ];
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(AsignacionCargador::class, 'serial_cargador', 'serial');
    }

    public function asignacion(): HasOne
    {
        return $this->hasOne(AsignacionCargador::class, 'serial_cargador', 'serial')
            ->whereNull('fecha_fin')
            ->latest('fecha_inicio');
    }

    public function asignacionActiva(): HasOne
    {
        return $this->asignacion();
    }

    /**
     * Asignación vigente del cargador: el equipo y, si ese equipo tiene usuario, su nombre.
     * Sin asignación, ambos valores quedan en null. Con equipo y sin usuario, la descripción es «Sin usuario».
     *
     * @return array{equipo: string|null, usuario: string|null}
     */
    public function resumenAsignacionEquipo(): array
    {
        return once(function (): array {
            $equipo = $this->asignacion?->equipo;

            if ($equipo === null) {
                return [
                    'equipo' => null,
                    'usuario' => null,
                ];
            }

            $nombreEquipo = trim((string) $equipo->nombre_equipo);
            $usuario = $equipo->asignacionActiva?->usuario;
            $nombreUsuario = trim((string) ($usuario?->name ?? ''));

            if ($nombreUsuario === '' && $usuario !== null) {
                $nombreUsuario = trim("{$usuario->nombres} {$usuario->apellidos}");
            }

            return [
                'equipo' => $nombreEquipo === ''
                    ? $equipo->service_tag
                    : "{$equipo->service_tag} — {$nombreEquipo}",
                'usuario' => $nombreUsuario !== '' ? $nombreUsuario : 'Sin usuario',
            ];
        });
    }
}

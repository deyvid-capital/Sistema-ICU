<?php

namespace App\Models;

use App\Models\Concerns\LogsIcuActivity;
use App\Models\Concerns\PreventsForceDeleteWithDependents;
use Database\Factories\CelularFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Celular de la empresa. El id es un uuid que se genera solo; el equipo se
 * identifica ante las personas por marca, modelo e IMEI (texto libre: uno o
 * dos, dual SIM).
 * No tiene papelera: se elimina de verdad, y no se puede eliminar mientras
 * tenga asignaciones o cargadores.
 */
class Celular extends Model
{
    /** @use HasFactory<CelularFactory> */
    use HasFactory;

    use HasUuids;
    use LogsIcuActivity;
    use PreventsForceDeleteWithDependents;

    protected static array $forceDeleteGuardedRelations = ['asignaciones', 'cargadores', 'asignacionesCargador'];

    protected $table = 'celulares';

    protected $fillable = [
        'fecha_compra',
        'precio',
        'marca',
        'modelo',
        'imei',
        'procesador',
        'disco',
        'ram',
        'bateria',
        'color',
    ];

    protected function casts(): array
    {
        return [
            'fecha_compra' => 'date',
        ];
    }

    /**
     * Nombre para mostrar en selectores y tablas: «Samsung A54».
     */
    protected function etiqueta(): Attribute
    {
        return Attribute::get(
            fn (): string => trim(($this->marca ?? '').' '.($this->modelo ?? '')) ?: 'Celular',
        );
    }

    /**
     * Get the assignments for the phone.
     */
    public function asignaciones(): HasMany
    {
        return $this->hasMany(AsigCelular::class, 'celular_id', 'id');
    }

    /**
     * Asignación vigente (sin fecha de fin).
     */
    public function asignacionActiva(): HasOne
    {
        return $this->hasOne(AsigCelular::class, 'celular_id', 'id')
            ->whereNull('fecha_fin')
            ->latest('fecha_inicio');
    }

    /**
     * Get the charger assignments for the phone.
     */
    public function asignacionesCargador(): HasMany
    {
        return $this->hasMany(AsigCargadorCel::class, 'celulares_id', 'id');
    }

    /**
     * The chargers that belong to the phone.
     */
    public function cargadores(): BelongsToMany
    {
        return $this->belongsToMany(
            CargadorCel::class,
            'asignaciones_cargadores_celulares',
            'celulares_id',
            'cargador_serial',
            'id',
            'serial'
        )->withPivot(['motivo', 'fecha'])->withTimestamps();
    }
}

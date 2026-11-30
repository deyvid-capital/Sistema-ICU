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

/**
 * Celular de la empresa. El id es un uuid que se genera solo; el equipo se
 * identifica ante las personas por marca, modelo e IMEI (uno o dos, dual SIM).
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
        'imeis',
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
     * Los IMEI se guardan sin espacios, sin repetir y ordenados, para que el
     * índice único de la base los compare igual sin importar el orden.
     *
     * @return Attribute<list<string>, list<string>|null>
     */
    protected function imeis(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): array => $value === null ? [] : (array) json_decode($value, true),
            set: function (mixed $value): ?string {
                $imeis = collect(is_array($value) ? $value : [$value])
                    ->map(fn (mixed $imei): string => preg_replace('/\s+/', '', (string) $imei))
                    ->filter()
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();

                return $imeis === [] ? null : json_encode($imeis);
            },
        );
    }

    /**
     * Nombre para mostrar en selectores y tablas: «Samsung A54 · IMEI 3567…».
     */
    protected function etiqueta(): Attribute
    {
        return Attribute::get(function (): string {
            $nombre = trim(($this->marca ?? '').' '.($this->modelo ?? '')) ?: 'Celular';
            $imeis = $this->imeis;

            return $imeis === [] ? $nombre : $nombre.' · IMEI '.implode(' / ', $imeis);
        });
    }

    /**
     * Get the assignments for the phone.
     */
    public function asignaciones(): HasMany
    {
        return $this->hasMany(AsigCelular::class, 'celular_id', 'id');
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

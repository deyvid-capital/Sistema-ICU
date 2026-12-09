<?php

namespace App\Models;

use App\Enums\AccesorioEquipo;
use App\Enums\EquipoFormularioPdfTipo;
use App\Enums\OrigenRecepcion;
use App\Models\Concerns\EsDocumentoDeAsignacion;
use App\Models\Concerns\HasDocumentoOficialPdf;
use App\Models\Concerns\LogsIcuActivity;
use Database\Factories\RecepcionEquipoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Formulario de recepción de un equipo. Al registrarla se cierra la asignación
 * (App\Services\Asignaciones\AsignacionesEquipo::recibir).
 *
 * @property list<string> $accesorios Accesorios devueltos (valores de AccesorioEquipo).
 * @property OrigenRecepcion $origen
 */
class RecepcionEquipo extends Model
{
    /** @use HasFactory<RecepcionEquipoFactory> */
    use EsDocumentoDeAsignacion;

    use HasDocumentoOficialPdf;
    use HasFactory;
    use LogsIcuActivity;

    protected $table = 'recepciones_equipos';

    protected $fillable = [
        'asignacion_id',
        'numero',
        'fecha',
        'accesorios',
        'origen',
        'observaciones',
    ];

    protected $attributes = [
        'accesorios' => '[]',
        'origen' => 'manual',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'accesorios' => 'array',
            'origen' => OrigenRecepcion::class,
        ];
    }

    public function asignacion(): BelongsTo
    {
        return $this->belongsTo(AsignacionEquipo::class, 'asignacion_id');
    }

    public function pdfs(): MorphMany
    {
        return $this->morphMany(PdfEquipo::class, 'documento');
    }

    public function firmantes(): MorphMany
    {
        return $this->morphMany(Firmante::class, 'documento');
    }

    /**
     * Accesorios que se entregaron y no volvieron.
     *
     * @return list<AccesorioEquipo>
     */
    public function accesoriosFaltantes(): array
    {
        $entregados = $this->asignacion?->entrega?->accesorios ?? [];

        return array_values(array_map(
            AccesorioEquipo::from(...),
            array_diff($entregados, $this->accesorios ?? []),
        ));
    }

    public static function formularioPdfTipo(): EquipoFormularioPdfTipo
    {
        return EquipoFormularioPdfTipo::Recepcion;
    }
}

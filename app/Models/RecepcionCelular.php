<?php

namespace App\Models;

use App\Enums\CelularFormularioPdfTipo;
use App\Enums\OrigenRecepcion;
use App\Models\Concerns\EsDocumentoDeAsignacion;
use App\Models\Concerns\HasDocumentoOficialCelularPdf;
use App\Models\Concerns\LogsIcuActivity;
use Database\Factories\RecepcionCelularFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Formulario de recepción de un celular. Al registrarla se cierra la asignación
 * (App\Services\Asignaciones\AsignacionesCelular::recibir).
 *
 * @property OrigenRecepcion $origen
 */
class RecepcionCelular extends Model
{
    /** @use HasFactory<RecepcionCelularFactory> */
    use EsDocumentoDeAsignacion;

    use HasDocumentoOficialCelularPdf;
    use HasFactory;
    use LogsIcuActivity;

    protected $table = 'recepciones_celulares';

    protected $fillable = [
        'asignacion_id',
        'numero',
        'fecha',
        'origen',
        'nota',
    ];

    protected $attributes = [
        'origen' => 'manual',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'origen' => OrigenRecepcion::class,
        ];
    }

    public function asignacion(): BelongsTo
    {
        return $this->belongsTo(AsigCelular::class, 'asignacion_id');
    }

    public function pdfs(): MorphMany
    {
        return $this->morphMany(PdfCelular::class, 'documento');
    }

    public function firmantes(): MorphMany
    {
        return $this->morphMany(Firmante::class, 'documento');
    }

    public static function formularioPdfTipo(): CelularFormularioPdfTipo
    {
        return CelularFormularioPdfTipo::Recepcion;
    }
}

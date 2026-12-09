<?php

namespace App\Models;

use App\Enums\CelularFormularioPdfTipo;
use App\Models\Concerns\EsDocumentoDeAsignacion;
use App\Models\Concerns\HasDocumentoOficialCelularPdf;
use App\Models\Concerns\LogsIcuActivity;
use Database\Factories\EntregaCelularFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Formulario de entrega de un celular. Al registrarla se abre la asignación
 * (App\Services\Asignaciones\AsignacionesCelular::entregar).
 */
class EntregaCelular extends Model
{
    /** @use HasFactory<EntregaCelularFactory> */
    use EsDocumentoDeAsignacion;

    use HasDocumentoOficialCelularPdf;
    use HasFactory;
    use LogsIcuActivity;

    protected $table = 'entregas_celulares';

    protected $fillable = [
        'asignacion_id',
        'numero',
        'fecha',
        'nota',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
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
        return CelularFormularioPdfTipo::Entrega;
    }
}

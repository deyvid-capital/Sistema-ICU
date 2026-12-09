<?php

namespace App\Models;

use App\Enums\AccesorioEquipo;
use App\Enums\EquipoFormularioPdfTipo;
use App\Models\Concerns\EsDocumentoDeAsignacion;
use App\Models\Concerns\HasDocumentoOficialPdf;
use App\Models\Concerns\LogsIcuActivity;
use Database\Factories\EntregaEquipoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Formulario de entrega de un equipo. Al registrarla se abre la asignación
 * (App\Services\Asignaciones\AsignacionesEquipo::entregar).
 *
 * @property list<string> $accesorios Valores de AccesorioEquipo.
 */
class EntregaEquipo extends Model
{
    /** @use HasFactory<EntregaEquipoFactory> */
    use EsDocumentoDeAsignacion;

    use HasDocumentoOficialPdf;
    use HasFactory;
    use LogsIcuActivity;

    protected $table = 'entregas_equipos';

    protected $fillable = [
        'asignacion_id',
        'numero',
        'fecha',
        'accesorios',
        'observaciones',
        'nota',
    ];

    protected $attributes = [
        'accesorios' => '[]',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'accesorios' => 'array',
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

    public function incluyeAccesorio(AccesorioEquipo $accesorio): bool
    {
        return in_array($accesorio->value, $this->accesorios ?? [], true);
    }

    public static function formularioPdfTipo(): EquipoFormularioPdfTipo
    {
        return EquipoFormularioPdfTipo::Entrega;
    }
}

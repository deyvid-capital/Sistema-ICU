<?php

namespace App\Models;

use App\Models\Concerns\LogsIcuActivity;
use Database\Factories\AsigCargadorCelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AsigCargadorCel extends Model
{
    /** @use HasFactory<AsigCargadorCelFactory> */
    use HasFactory;

    use LogsIcuActivity;

    protected $table = 'asignaciones_cargadores_celulares';

    protected $fillable = [
        'celulares_id',
        'cargador_serial',
        'motivo',
        'fecha',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
        ];
    }

    public function celular(): BelongsTo
    {
        return $this->belongsTo(Celular::class, 'celulares_id', 'id');
    }

    public function cargador(): BelongsTo
    {
        return $this->belongsTo(CargadorCel::class, 'cargador_serial', 'serial');
    }
}

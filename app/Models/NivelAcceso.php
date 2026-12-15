<?php

namespace App\Models;

use App\Models\Concerns\LogsIcuActivity;
use Database\Factories\NivelAccesoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Catálogo de niveles de acceso a sistemas. Se administra desde el selector del
 * formulario de acceso a sistema; un acceso puede tener varios niveles.
 */
class NivelAcceso extends Model
{
    /** @use HasFactory<NivelAccesoFactory> */
    use HasFactory;

    use LogsIcuActivity;

    protected $table = 'niveles_acceso';

    protected $fillable = [
        'nombre',
    ];

    /**
     * Accesos a sistemas que tienen este nivel.
     */
    public function accesosSistemas(): BelongsToMany
    {
        return $this->belongsToMany(AccesoSistema::class, 'acceso_sistema_nivel', 'nivel_acceso_id', 'acceso_sistema_id');
    }
}

<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * El nombre no puede repetirse en el catálogo aunque cambien mayúsculas o
 * espacios a los lados («VM-01» y « vm-01 » son el mismo). Acompaña a los
 * índices únicos sobre lower(columna) de la base de datos.
 */
class NombreUnicoSinMayusculas implements ValidationRule
{
    /**
     * @param  class-string<Model>  $modelo
     */
    public function __construct(
        public string $modelo,
        public string $columna,
        public string $mensaje,
        public mixed $ignorarId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        $existe = $this->modelo::query()
            ->whereRaw("lower({$this->columna}) = ?", [mb_strtolower(trim((string) $value))])
            ->when(filled($this->ignorarId), fn ($query) => $query->whereKeyNot($this->ignorarId))
            ->exists();

        if ($existe) {
            $fail($this->mensaje);
        }
    }
}

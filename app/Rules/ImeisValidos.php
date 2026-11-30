<?php

namespace App\Rules;

use App\Models\Celular;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * IMEI de un celular: uno o dos (dual SIM), de 15 dígitos cada uno, sin
 * repetirse entre sí ni con los de otro celular.
 */
class ImeisValidos implements ValidationRule
{
    public const MAXIMO = 2;

    public function __construct(public ?Celular $celularActual = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $imeis = collect(is_array($value) ? $value : [$value])
            ->map(fn (mixed $imei): string => preg_replace('/\s+/', '', (string) $imei))
            ->filter()
            ->values();

        if ($imeis->count() > self::MAXIMO) {
            $fail('Un celular tiene como máximo '.self::MAXIMO.' IMEI.');

            return;
        }

        if ($imeis->duplicates()->isNotEmpty()) {
            $fail('Los dos IMEI no pueden ser iguales.');

            return;
        }

        foreach ($imeis as $imei) {
            if (! preg_match('/^\d{15}$/', $imei)) {
                $fail("El IMEI {$imei} debe tener 15 dígitos.");

                return;
            }

            $enOtroCelular = Celular::query()
                ->whereJsonContains('imeis', $imei)
                ->when($this->celularActual?->exists, fn ($query) => $query->whereKeyNot($this->celularActual->getKey()))
                ->exists();

            if ($enOtroCelular) {
                $fail("El IMEI {$imei} ya está registrado en otro celular.");

                return;
            }
        }
    }
}

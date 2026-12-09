<?php

namespace Database\Factories;

use App\Models\AsigCelular;
use App\Models\Celular;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AsigCelular>
 */
class AsigCelularFactory extends Factory
{
    protected $model = AsigCelular::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'celular_id' => Celular::factory(),
            'usuario_id' => User::factory(),
            'fecha_inicio' => fake()->dateTimeBetween('-1 year', '-1 month')->format('Y-m-d'),
            'fecha_fin' => null,
        ];
    }

    /**
     * Asignación ya recibida (sin crear la recepción; ver RecepcionCelularFactory).
     */
    public function cerrada(?string $fechaFin = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'fecha_fin' => $fechaFin ?? fake()->dateTimeBetween($attributes['fecha_inicio'], 'now')->format('Y-m-d'),
        ]);
    }
}

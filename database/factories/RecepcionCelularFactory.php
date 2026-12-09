<?php

namespace Database\Factories;

use App\Models\AsigCelular;
use App\Models\RecepcionCelular;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecepcionCelular>
 */
class RecepcionCelularFactory extends Factory
{
    protected $model = RecepcionCelular::class;

    /**
     * @return array<string, mixed>
     */
    /**
     * La fecha de la recepción es la fecha de baja de su asignación; si la
     * asignación seguía abierta, se cierra con esa fecha.
     */
    public function definition(): array
    {
        return [
            'asignacion_id' => AsigCelular::factory()->cerrada(),
            'numero' => fake()->unique()->numerify('###-2026'),
            'fecha' => fn (array $attributes) => (AsigCelular::query()->find($attributes['asignacion_id'])?->fecha_fin) ?? today(),
            'nota' => fake()->optional()->sentence(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (RecepcionCelular $recepcion): void {
            $recepcion->asignacion()->whereNull('fecha_fin')->update(['fecha_fin' => $recepcion->fecha]);
        });
    }
}

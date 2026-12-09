<?php

namespace Database\Factories;

use App\Models\AsigCelular;
use App\Models\EntregaCelular;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EntregaCelular>
 */
class EntregaCelularFactory extends Factory
{
    protected $model = EntregaCelular::class;

    /**
     * @return array<string, mixed>
     */
    /**
     * La fecha de la entrega es la fecha de alta de su asignación.
     */
    public function definition(): array
    {
        return [
            'asignacion_id' => AsigCelular::factory(),
            'numero' => fake()->unique()->numerify('###-2026'),
            'fecha' => fn (array $attributes) => AsigCelular::query()->find($attributes['asignacion_id'])?->fecha_inicio ?? today(),
            'nota' => fake()->optional()->paragraph(),
            'observaciones' => fake()->optional()->sentence(),
        ];
    }
}

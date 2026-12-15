<?php

namespace Database\Factories;

use App\Models\NivelAcceso;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NivelAcceso>
 */
class NivelAccesoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->words(2, true),
        ];
    }
}

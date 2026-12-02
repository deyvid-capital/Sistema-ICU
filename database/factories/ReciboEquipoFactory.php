<?php

namespace Database\Factories;

use App\Models\Equipo;
use App\Models\ReciboEquipo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReciboEquipo>
 */
class ReciboEquipoFactory extends Factory
{
    protected $model = ReciboEquipo::class;

    public function definition(): array
    {
        return [
            'fecha' => fake()->dateTimeBetween('-1 year', 'now'),
            'url' => fake()->optional()->url(),
            'observaciones' => fake()->optional()->sentence(),
        ];
    }

    public function conEquipos(int $count = 1): static
    {
        return $this->afterCreating(function (ReciboEquipo $recibo) use ($count): void {
            Equipo::factory()
                ->count($count)
                ->create(['recibo_equipo_id' => $recibo->id]);
        });
    }
}

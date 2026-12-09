<?php

namespace Database\Factories;

use App\Models\AsignacionEquipo;
use App\Models\RecepcionEquipo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecepcionEquipo>
 */
class RecepcionEquipoFactory extends Factory
{
    protected $model = RecepcionEquipo::class;

    /**
     * La fecha de la recepción es la fecha de baja de su asignación; si la
     * asignación seguía abierta, se cierra con esa fecha.
     */
    public function definition(): array
    {
        return [
            'asignacion_id' => AsignacionEquipo::factory()->cerrada(),
            'numero' => sprintf('%03d-%d', fake()->unique()->numberBetween(1, 99999), (int) now()->format('Y')),
            'fecha' => fn (array $attributes) => (AsignacionEquipo::query()->find($attributes['asignacion_id'])?->fecha_fin) ?? today(),
            'observaciones' => fake()->optional()->sentence(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (RecepcionEquipo $recepcion): void {
            $recepcion->asignacion()->whereNull('fecha_fin')->update(['fecha_fin' => $recepcion->fecha]);
        });
    }
}

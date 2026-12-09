<?php

namespace Database\Factories;

use App\Enums\AccesorioEquipo;
use App\Models\AsignacionEquipo;
use App\Models\EntregaEquipo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EntregaEquipo>
 */
class EntregaEquipoFactory extends Factory
{
    protected $model = EntregaEquipo::class;

    /**
     * La fecha de la entrega es la fecha de alta de su asignación.
     */
    public function definition(): array
    {
        return [
            'asignacion_id' => AsignacionEquipo::factory(),
            'numero' => sprintf('%03d-%d', fake()->unique()->numberBetween(1, 99999), (int) now()->format('Y')),
            'fecha' => fn (array $attributes) => AsignacionEquipo::query()->find($attributes['asignacion_id'])?->fecha_inicio ?? today(),
            'accesorios' => fake()->randomElements(array_column(AccesorioEquipo::cases(), 'value'), fake()->numberBetween(0, 3)),
            'observaciones' => fake()->optional()->sentence(),
            'nota' => fake()->optional()->sentence(),
        ];
    }
}

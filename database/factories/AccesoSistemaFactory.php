<?php

namespace Database\Factories;

use App\Models\AccesoSistema;
use App\Models\NivelAcceso;
use App\Models\Sistema;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccesoSistema>
 */
class AccesoSistemaFactory extends Factory
{
    protected $model = AccesoSistema::class;

    public function definition(): array
    {
        return [
            'usuario_id' => User::query()->inRandomOrder()->value('id') ?? User::factory(),
            'id_sistema' => Sistema::query()->inRandomOrder()->value('id_sistema') ?? Sistema::factory(),
            'usuario_sistema' => fake()->userName(),
            'estado' => fake()->boolean(80),
            'fecha_inicio' => fake()->date(),
            'fecha_fin' => fake()->optional()->date(),
            'observaciones' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Acceso con estos niveles; los crea en el catálogo si no existen.
     */
    public function conNiveles(string ...$niveles): static
    {
        return $this->afterCreating(fn (AccesoSistema $acceso) => $acceso->nivelesAcceso()->sync(array_map(
            fn (string $nivel): int => NivelAcceso::query()->firstOrCreate(['nombre' => $nivel])->getKey(),
            $niveles,
        )));
    }
}

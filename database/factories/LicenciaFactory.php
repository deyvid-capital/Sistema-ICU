<?php

namespace Database\Factories;

use App\Enums\OrigenLicencia;
use App\Models\Licencia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Licencia>
 */
class LicenciaFactory extends Factory
{
    protected $model = Licencia::class;

    public function definition(): array
    {
        return [
            'nombre_licencia' => fake()->unique()->bothify('Licencia-###-??'),
            'categoria' => fake()->randomElement(['MICROSOFT', 'ADOBE', 'ANTIVIRUS', 'VPN', 'OTRO']),
            'descripcion' => fake()->optional()->sentence(),
            'estado' => fake()->boolean(85),
            'total_licencias' => 100,
        ];
    }

    /**
     * Licencia sincronizada desde Microsoft Graph.
     */
    public function deMicrosoft(?string $skuId = null, ?string $partNumber = null): static
    {
        return $this->state(fn (): array => [
            'categoria' => 'MICROSOFT',
            'estado' => true,
            'graph_sku_id' => $skuId ?? fake()->uuid(),
            'sku_part_number' => $partNumber ?? strtoupper(fake()->unique()->bothify('SKU_????')),
            'consumidas' => 0,
            'estado_graph' => 'Enabled',
            'origen' => OrigenLicencia::Graph,
            'last_seen_at' => now(),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\database\factories;

use CapitalSafi\Shield\Tests\Fixtures\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    protected $model = Team::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company(),
        ];
    }
}

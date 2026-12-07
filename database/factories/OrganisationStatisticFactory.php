<?php

namespace Database\Factories;

use App\Models\OrganisationStatistic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganisationStatistic>
 */
class OrganisationStatisticFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'value' => (string) fake()->numberBetween(1, 500),
            'unit' => fake()->randomElement(['communities', 'schools', 'volunteers', 'years']),
            'label' => fake()->sentence(),
            'sort_order' => 0,
        ];
    }
}

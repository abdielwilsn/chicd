<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Programmes', 'Finance', 'Human Resources', 'Research', 'Communications', 'Monitoring and Evaluation', 'Administration']).' '.fake()->unique()->numberBetween(1, 9999),
            'head_id' => null,
        ];
    }
}

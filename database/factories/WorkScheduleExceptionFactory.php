<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WorkScheduleException;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkScheduleException>
 */
class WorkScheduleExceptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'date' => fake()->dateTimeBetween('now', '+1 month')->format('Y-m-d'),
            'starts_at' => '12:00',
            'ends_at' => '20:00',
            'note' => null,
        ];
    }

    /**
     * Indicate that the staff member does not work on the day.
     */
    public function dayOff(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => null,
            'ends_at' => null,
        ]);
    }
}

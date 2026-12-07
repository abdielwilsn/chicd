<?php

namespace Database\Factories;

use App\Enums\TimesheetStatus;
use App\Models\Timesheet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Timesheet>
 */
class TimesheetFactory extends Factory
{
    /**
     * Define the model's default state: last month, awaiting approval.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'month' => now(config('chicd.timezone'))->subMonthNoOverflow()->format('Y-m-01'),
            'status' => TimesheetStatus::Pending,
        ];
    }

    /**
     * A timesheet returned to the staff member for correction.
     */
    public function returned(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TimesheetStatus::Returned,
            'return_note' => 'Please add the missing field activity on the 14th.',
            'returned_by' => User::factory()->admin(),
            'returned_at' => now(),
        ]);
    }

    /**
     * A timesheet the reviewing officer has approved, which locks its records.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TimesheetStatus::Approved,
            'approved_by' => User::factory()->admin(),
            'approved_at' => now(),
        ]);
    }

    /**
     * An approved timesheet submitted for finalising.
     */
    public function submitted(): static
    {
        return $this->approved()->state(fn (array $attributes) => [
            'status' => TimesheetStatus::Submitted,
            'submitted_by' => fn (array $attributes) => $attributes['approved_by'],
            'submitted_at' => now(),
        ]);
    }

    /**
     * A finalised timesheet, whose pay can be approved.
     */
    public function finalised(): static
    {
        return $this->submitted()->state(fn (array $attributes) => [
            'status' => TimesheetStatus::Finalised,
            'finalised_by' => User::factory()->admin(),
            'finalised_at' => now(),
        ]);
    }
}

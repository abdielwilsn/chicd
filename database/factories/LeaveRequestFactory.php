<?php

namespace Database\Factories;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\RequestCategory;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsOn = now()->addWeek()->startOfWeek();

        return [
            'user_id' => User::factory(),
            'category' => RequestCategory::Leave,
            'type' => LeaveType::Annual,
            'starts_on' => $startsOn->toDateString(),
            'ends_on' => $startsOn->addDays(4)->toDateString(),
            'reason' => fake()->sentence(),
            'status' => LeaveStatus::Pending,
        ];
    }

    /**
     * Leave an admin has approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => LeaveStatus::Approved,
            'decided_at' => now(),
        ]);
    }

    /**
     * A request an officer has declined.
     */
    public function declined(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => LeaveStatus::Declined,
            'decided_at' => now(),
            'decision_note' => 'Not this month.',
        ]);
    }

    /**
     * A request for an absence to be approved.
     */
    public function absence(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => RequestCategory::Absence,
            'type' => null,
        ]);
    }

    /**
     * A request for permission during one day.
     */
    public function permission(string $from = '10:00', string $to = '12:00'): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => RequestCategory::Permission,
            'type' => null,
            'ends_on' => $attributes['starts_on'],
            'starts_at_time' => $from,
            'ends_at_time' => $to,
        ]);
    }

    /**
     * A request currently with an officer.
     */
    public function withOfficer(User $officer): static
    {
        return $this->state(fn (array $attributes) => [
            'current_officer_id' => $officer->id,
        ]);
    }
}

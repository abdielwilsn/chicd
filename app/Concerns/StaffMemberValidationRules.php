<?php

namespace App\Concerns;

use App\Enums\EmploymentType;
use App\Enums\Permission;
use App\Enums\StaffCategory;
use App\Models\Department;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Validation for a staff member's account and employment details, shared by
 * the add and edit forms on the Staff accounts page.
 */
trait StaffMemberValidationRules
{
    /**
     * Get the validation rules for a staff member's details. Administrators
     * limited to their own units may only place staff in those units.
     *
     * @return array<string, array<int, ValidationRule|string|object>>
     */
    protected function staffMemberRules(User $administrator, ?User $member = null): array
    {
        $departmentRule = $administrator->hasPermission(Permission::AccessAllUnits)
            ? ['nullable', 'integer', Rule::exists(Department::class, 'id')]
            : ['required', 'integer', Rule::in($administrator->unitDepartmentIds())];

        $colleagueRule = ['nullable', 'integer', Rule::exists(User::class, 'id')->whereNull('deactivated_at')];

        if ($member !== null) {
            $colleagueRule[] = Rule::notIn([$member->id]);
        }

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($member?->id)],
            'staff_number' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\/\-.]+$/', Rule::unique(User::class, 'staff_number')->ignore($member?->id)],
            'department_id' => $departmentRule,
            'line_manager_id' => $colleagueRule,
            'supervisor_id' => $colleagueRule,
            'timesheet_reviewer_id' => $colleagueRule,
            'job_title' => ['nullable', 'string', 'max:120'],
            'employment_type' => ['nullable', Rule::enum(EmploymentType::class)],
            'staff_category' => ['required', Rule::enum(StaffCategory::class)],
            'employment_started_on' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * Get the messages shown when a staff member's details are invalid.
     *
     * @return array<string, string>
     */
    protected function staffMemberMessages(): array
    {
        return [
            'email.unique' => 'Someone already has an account with this email address.',
            'staff_number.unique' => 'Another staff member already has this staff ID.',
            'staff_number.regex' => 'A staff ID can contain only letters, numbers, slashes, dashes and full stops.',
            'department_id.required' => 'Choose one of your units for this staff member.',
            'department_id.in' => 'You can only place staff in the units you belong to or head.',
            'line_manager_id.not_in' => 'A staff member cannot be their own line manager.',
            'supervisor_id.not_in' => 'A staff member cannot be their own supervisor.',
            'timesheet_reviewer_id.not_in' => 'A staff member cannot review their own timesheets.',
            'staff_category.required' => 'Choose the staff member\'s category.',
        ];
    }

    /**
     * The validated details as column values.
     *
     * @return array<string, mixed>
     */
    public function staffMemberAttributes(): array
    {
        $validated = $this->safe()->only(['staff_number', 'department_id', 'line_manager_id', 'supervisor_id', 'timesheet_reviewer_id', 'job_title', 'employment_type', 'staff_category', 'employment_started_on']);

        return [
            'name' => $this->string('name')->trim()->toString(),
            'email' => $this->string('email')->trim()->lower()->toString(),
            ...array_map(fn (mixed $value): mixed => is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value, $validated),
        ];
    }
}

<?php

namespace App\Http\Resources;

use App\Enums\DeductionMethod;
use App\Enums\Permission;
use App\Models\StaffDeduction;
use App\Models\User;
use App\Models\WorkScheduleException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A staff portal account as listed for admins. The salary is left out for
 * administrators who may not see salaries.
 *
 * @mixin User
 */
class AdminStaffMemberResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'staff_number' => $this->staff_number,
            'job_title' => $this->job_title,
            'department_id' => $this->department_id,
            'department' => $this->whenLoaded('department', fn () => $this->department?->name),
            'line_manager_id' => $this->line_manager_id,
            'line_manager' => $this->whenLoaded('lineManager', fn () => $this->lineManager?->name),
            'supervisor_id' => $this->supervisor_id,
            'timesheet_reviewer_id' => $this->timesheet_reviewer_id,
            'supervisor' => $this->whenLoaded('supervisor', fn () => $this->supervisor?->name),
            'employment_type' => $this->employment_type?->value,
            'employment_type_label' => $this->employment_type?->label(),
            'employment_started_on' => $this->employment_started_on?->toDateString(),
            'staff_category' => $this->staff_category?->value,
            'staff_category_label' => $this->staff_category?->label(),
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'permissions' => $this->grantedPermissions(),
            'has_own_hours' => $this->work_schedule !== null,
            'weekly_schedule' => $this->weeklySchedule(),
            'schedule_exceptions' => $this->whenLoaded('workScheduleExceptions', fn () => $this->workScheduleExceptions->map(fn (WorkScheduleException $exception): array => [
                'id' => $exception->id,
                'date' => $exception->date->toDateString(),
                'label' => $exception->date->format('D j M Y'),
                'hours' => $exception->isWorkingDay() ? $exception->starts_at.'–'.$exception->ends_at : null,
                'note' => $exception->note,
            ])->values()),
            'is_current_user' => $this->resource->is($request->user()),
            'is_protected' => ! $request->user()->canManageAccountOf($this->resource),
            'has_two_factor' => $this->two_factor_confirmed_at !== null,
            'added_on' => $this->created_at?->setTimezone(config('chicd.timezone'))->format('j M Y'),
            'is_active' => $this->isActive(),
            'monthly_salary' => $this->when(
                $request->user()->hasPermission(Permission::ViewSalaries),
                fn () => $this->monthly_salary === null ? null : $this->monthly_salary / 100,
            ),
            'deductions' => $this->when(
                $request->user()->hasPermission(Permission::ViewSalaries) && $this->resource->relationLoaded('staffDeductions'),
                fn () => $this->staffDeductions->map(fn (StaffDeduction $deduction): array => [
                    'deduction_type_id' => $deduction->deduction_type_id,
                    'method' => $deduction->method->value,
                    'value' => match ($deduction->method) {
                        DeductionMethod::Percentage => rtrim(rtrim((string) $deduction->rate, '0'), '.'),
                        DeductionMethod::Fixed => $deduction->amount === null ? null : (string) ($deduction->amount / 100),
                        DeductionMethod::NotApplicable => null,
                    },
                ])->values(),
            ),
            'deactivated_on' => $this->deactivated_at?->setTimezone(config('chicd.timezone'))->format('j M Y'),
            'deactivated_by' => $this->whenLoaded('deactivatedBy', fn () => $this->deactivatedBy?->name),
        ];
    }
}

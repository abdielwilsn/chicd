<?php

namespace App\Http\Requests;

use App\Enums\LeaveType;
use App\Enums\RequestCategory;
use App\Models\Timesheet;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLeaveRequestRequest extends FormRequest
{
    /**
     * Prepare the data for validation: a permission request covers one day.
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('category') === RequestCategory::Permission->value) {
            $this->merge(['ends_on' => $this->input('starts_on')]);
        }
    }

    /**
     * Get the validation rules that apply to the request. Requests may be in
     * the past (sick leave and absences are often recorded afterwards) but
     * not more than a year ahead. Leave of the "Other" type must be named;
     * absence and permission requests need a reason.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $category = $this->input('category');

        return [
            'category' => ['required', Rule::enum(RequestCategory::class)],
            'type' => [Rule::excludeIf($category !== RequestCategory::Leave->value), 'required', Rule::enum(LeaveType::class)],
            'custom_type' => [Rule::excludeIf($category !== RequestCategory::Leave->value || $this->input('type') !== LeaveType::Other->value), 'required', 'string', 'max:120'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on', 'before_or_equal:'.now(config('chicd.timezone'))->addYear()->toDateString()],
            'starts_at_time' => [Rule::excludeIf($category !== RequestCategory::Permission->value), 'required', 'date_format:H:i'],
            'ends_at_time' => [Rule::excludeIf($category !== RequestCategory::Permission->value), 'required', 'date_format:H:i', 'after:starts_at_time'],
            'reason' => [Rule::requiredIf($category !== RequestCategory::Leave->value), 'nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'custom_type.required' => 'Name the type of leave, for example "Conference attendance" or "Examination leave".',
            'ends_on.after_or_equal' => 'The last day cannot be before the first day.',
            'ends_on.before_or_equal' => 'Requests can be made up to a year ahead.',
            'starts_at_time.required' => 'Give the time you will be away from.',
            'ends_at_time.required' => 'Give the time you will be back.',
            'ends_at_time.after' => 'The time you will be back must be after the time you leave.',
            'reason.required' => 'Please give a reason for the request.',
        ];
    }

    /**
     * Refuse leave or absence that overlaps a request already made or
     * approved, or anything in a month whose timesheet is approved.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $startsOn = $this->startsOn();
                $endsOn = $this->endsOn();
                $category = $this->category();

                if ($category !== RequestCategory::Permission
                    && $this->user()->leaveRequests()->active()->whereNot('category', RequestCategory::Permission)->overlapping($startsOn, $endsOn)->exists()) {
                    $validator->errors()->add('starts_on', 'You already have leave or an absence requested or approved for some of these days.');
                } elseif (Timesheet::anyLockedBetween($this->user(), $startsOn, $endsOn)) {
                    $validator->errors()->add('starts_on', 'Your timesheet for this month is already approved. Ask an admin to reopen it first.');
                }
            },
        ];
    }

    /**
     * The kind of request.
     */
    public function category(): RequestCategory
    {
        return RequestCategory::from($this->string('category')->toString());
    }

    /**
     * The validated request as column values.
     *
     * @return array<string, mixed>
     */
    public function requestAttributes(): array
    {
        $category = $this->category();
        $isLeave = $category === RequestCategory::Leave;
        $type = $isLeave ? LeaveType::from($this->string('type')->toString()) : null;

        return [
            'category' => $category,
            'type' => $type,
            'custom_type' => $type === LeaveType::Other ? $this->string('custom_type')->squish()->toString() : null,
            'starts_on' => $this->startsOn()->toDateString(),
            'ends_on' => $this->endsOn()->toDateString(),
            'starts_at_time' => $category === RequestCategory::Permission ? $this->string('starts_at_time')->toString() : null,
            'ends_at_time' => $category === RequestCategory::Permission ? $this->string('ends_at_time')->toString() : null,
            'reason' => $this->filled('reason') ? $this->string('reason')->trim()->toString() : null,
        ];
    }

    /**
     * The first day.
     */
    public function startsOn(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->string('starts_on')->toString(), config('chicd.timezone'));
    }

    /**
     * The last day.
     */
    public function endsOn(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->string('ends_on')->toString(), config('chicd.timezone'));
    }
}

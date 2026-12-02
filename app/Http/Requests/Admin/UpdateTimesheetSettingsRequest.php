<?php

namespace App\Http\Requests\Admin;

use App\Models\SiteSetting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTimesheetSettingsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. The deadline stops
     * at the 28th so it falls in every month.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'submission_day' => ['required', 'integer', 'between:1,28'],
            'reminder_days' => ['required', 'integer', 'between:0,14'],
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
            'submission_day.between' => 'Choose a day from the 1st to the 28th, so the deadline falls in every month.',
            'reminder_days.between' => 'Choose from 0 to 14 days before the deadline.',
        ];
    }

    /**
     * The settings to save, keyed by setting.
     *
     * @return array<string, int>
     */
    public function timesheetSettings(): array
    {
        return [
            SiteSetting::TimesheetSubmissionDay => $this->integer('submission_day'),
            SiteSetting::TimesheetReminderDays => $this->integer('reminder_days'),
        ];
    }
}

<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWorkScheduleRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. Days are ISO day
     * numbers (1 = Monday); times are organisation time.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'uses_organisation_hours' => ['required', 'boolean'],
            'days' => ['exclude_if:uses_organisation_hours,true', 'required', 'array:1,2,3,4,5,6,7'],
            'days.*.works' => ['required', 'boolean'],
            'days.*.start' => ['exclude_unless:days.*.works,true', 'required', 'date_format:H:i'],
            'days.*.end' => ['exclude_unless:days.*.works,true', 'required', 'date_format:H:i', 'different:days.*.start'],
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
            'days.*.start.required' => 'Give a start time for each day worked.',
            'days.*.end.required' => 'Give a closing time for each day worked.',
            'days.*.end.different' => 'The closing time must differ from the start time.',
        ];
    }

    /**
     * The weekly hours to store, keyed by day, or null for the
     * organisation's hours.
     *
     * @return array<string, array{start: string, end: string}>|null
     */
    public function schedule(): ?array
    {
        if ($this->boolean('uses_organisation_hours')) {
            return null;
        }

        $schedule = [];
        foreach ($this->validated('days') as $day => $hours) {
            if ($hours['works']) {
                $schedule[(string) $day] = ['start' => $hours['start'], 'end' => $hours['end']];
            }
        }

        return $schedule;
    }
}

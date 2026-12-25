<?php

namespace App\Http\Requests\Admin;

use App\Models\SiteSetting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrganisationHoursRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. A change starts no
     * earlier than this month: completed months are already reviewed.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.SiteSetting::earliestHoursChange()],
            'days' => ['required', 'list'],
            'days.*' => ['required', 'integer', 'distinct', 'between:1,7'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i', 'after:start'],
            'grace_minutes' => ['required', 'integer', 'between:0,120'],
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
            'from.after_or_equal' => 'Choose a day in this month or later. Completed months keep the hours they had.',
            'days.required' => 'Choose at least one working day.',
            'end.after' => 'The closing time must be after the start time.',
        ];
    }

    /**
     * @return array{from: string, days: list<int>, start: string, end: string, grace_minutes: int}
     */
    public function hours(): array
    {
        $days = array_values(array_map(intval(...), $this->array('days')));
        sort($days);

        return [
            'from' => $this->string('from')->toString(),
            'days' => $days,
            'start' => $this->string('start')->toString(),
            'end' => $this->string('end')->toString(),
            'grace_minutes' => $this->integer('grace_minutes'),
        ];
    }
}

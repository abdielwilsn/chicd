<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveWorkLocationRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. The radius allows
     * for phone location accuracy, which is often 20 to 50 metres.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'geofence_radius_metres' => ['required', 'integer', 'min:20', 'max:5000'],
            'is_for_everyone' => ['required', 'boolean'],
            'staff_ids' => ['exclude_if:is_for_everyone,true', 'array'],
            'staff_ids.*' => ['integer', Rule::exists(User::class, 'id')],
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
            'geofence_radius_metres.min' => 'Use a radius of at least 20 metres: phone locations are rarely more precise than that.',
        ];
    }

    /**
     * The validated location details as column values.
     *
     * @return array<string, mixed>
     */
    public function locationAttributes(): array
    {
        return [
            'name' => $this->string('name')->trim()->toString(),
            'address' => $this->filled('address') ? $this->string('address')->trim()->toString() : null,
            'latitude' => (float) $this->validated('latitude'),
            'longitude' => (float) $this->validated('longitude'),
            'geofence_radius_metres' => (int) $this->validated('geofence_radius_metres'),
            'is_for_everyone' => $this->boolean('is_for_everyone'),
        ];
    }

    /**
     * The staff assigned to a location that is not for everyone.
     *
     * @return list<int>
     */
    public function staffIds(): array
    {
        return $this->boolean('is_for_everyone') ? [] : array_map(intval(...), $this->validated('staff_ids', []));
    }
}

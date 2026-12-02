<?php

namespace App\Http\Requests\Admin;

use App\Enums\LeaveStatus;
use App\Enums\RequestCategory;
use App\Models\Department;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportRequestsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. With no staff
     * chosen, every staff member within the administrator's reach is
     * included.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer', Rule::exists(User::class, 'id')],
            'department_id' => ['nullable', 'integer', Rule::exists(Department::class, 'id')],
            'category' => ['nullable', Rule::enum(RequestCategory::class)],
            'status' => ['nullable', Rule::enum(LeaveStatus::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }
}

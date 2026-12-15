<?php

namespace App\Http\Requests\Admin;

use App\Models\DeductionType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDeductionTypeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var DeductionType|null $type */
        $type = $this->route('deductionType');

        return [
            'name' => ['required', 'string', 'max:80', Rule::unique(DeductionType::class, 'name')->ignore($type?->id)],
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
            'name.unique' => 'There is already a deduction with this name.',
        ];
    }
}

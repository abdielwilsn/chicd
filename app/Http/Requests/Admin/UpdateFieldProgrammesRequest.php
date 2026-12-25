<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFieldProgrammesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'programmes' => ['required', 'list', 'max:40'],
            'programmes.*' => ['required', 'string', 'distinct:ignore_case', 'max:150'],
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
            'programmes.required' => 'List at least one programme.',
            'programmes.*.distinct' => 'A programme is listed twice.',
            'programmes.*.max' => 'A programme name is longer than 150 characters.',
        ];
    }
}

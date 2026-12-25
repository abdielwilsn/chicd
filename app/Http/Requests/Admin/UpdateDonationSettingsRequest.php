<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDonationSettingsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. Amounts are whole
     * naira, within what the Donate page accepts.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $limits = config('chicd.donation_amounts');

        return [
            'suggested' => ['required', 'list', 'min:2', 'max:6'],
            'suggested.*' => ['required', 'integer', 'distinct', "between:{$limits['minimum']},{$limits['maximum']}"],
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
            'suggested.min' => 'Give at least two amounts.',
            'suggested.*.required' => 'Enter an amount, or remove it.',
            'suggested.*.integer' => 'Enter whole naira, without kobo.',
            'suggested.*.distinct' => 'This amount is already listed.',
            'suggested.*.between' => 'Enter an amount between ₦:min and ₦:max.',
        ];
    }

    /**
     * The amounts, smallest first.
     *
     * @return list<int>
     */
    public function suggestedAmounts(): array
    {
        $amounts = array_values(array_map(intval(...), $this->array('suggested')));
        sort($amounts);

        return $amounts;
    }
}

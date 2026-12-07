<?php

namespace App\Http\Requests\Admin;

use App\Models\Timesheet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreWorkScheduleExceptionRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'is_day_off' => ['required', 'boolean'],
            'starts_at' => ['exclude_if:is_day_off,true', 'required', 'date_format:H:i'],
            'ends_at' => ['exclude_if:is_day_off,true', 'required', 'date_format:H:i', 'different:starts_at'],
            'note' => ['nullable', 'string', 'max:255'],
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
            'ends_at.different' => 'The closing time must differ from the start time.',
        ];
    }

    /**
     * Refuse a change to a day whose month's timesheet is already approved.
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

                /** @var User $member */
                $member = $this->route('user');
                $date = CarbonImmutable::createFromFormat('!Y-m-d', $this->string('date')->toString(), config('chicd.timezone'));

                if (Timesheet::anyLockedBetween($member, $date, $date)) {
                    $validator->errors()->add('date', 'The timesheet for this month is already approved. Reopen it before changing these hours.');
                }
            },
        ];
    }
}

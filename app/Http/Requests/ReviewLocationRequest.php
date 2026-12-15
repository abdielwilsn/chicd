<?php

namespace App\Http\Requests;

use App\Models\OfficeAttendance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewLocationRequest extends FormRequest
{
    /**
     * Only the staff member's supervisor, or someone who reviews their
     * timesheets, may review their flagged clock-ins.
     */
    public function authorize(): bool
    {
        /** @var OfficeAttendance $attendance */
        $attendance = $this->route('officeAttendance');

        return $this->user()->canReviewLocationOf($attendance->user);
    }

    /**
     * Get the validation rules that apply to the request. Declining needs a
     * reason, which the staff member sees.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['approve', 'decline'])],
            'note' => ['nullable', 'required_if:decision,decline', 'string', 'max:500'],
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
            'note.required_if' => 'Say why it is declined. The staff member will see this.',
        ];
    }

    /**
     * Whether the session is approved.
     */
    public function approves(): bool
    {
        return $this->validated('decision') === 'approve';
    }

    /**
     * The reviewer's note, if any.
     */
    public function note(): ?string
    {
        $note = $this->string('note')->squish()->toString();

        return $note === '' ? null : $note;
    }
}

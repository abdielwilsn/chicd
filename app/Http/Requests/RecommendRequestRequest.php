<?php

namespace App\Http\Requests;

use App\Actions\Requests\FindEligibleOfficers;
use App\Enums\CommentVisibility;
use App\Enums\RequestAction;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecommendRequestRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. The next officer
     * must be one the request can be forwarded to; a recommendation for
     * rejection needs a reason.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var LeaveRequest $leaveRequest */
        $leaveRequest = $this->route('leaveRequest');
        $eligibleIds = app(FindEligibleOfficers::class)->handle($leaveRequest, $this->user())->pluck('id')->all();

        return [
            'recommendation' => ['required', Rule::in([RequestAction::RecommendedApproval->value, RequestAction::RecommendedRejection->value])],
            'officer_id' => ['required', 'integer', Rule::in($eligibleIds)],
            'note' => ['required_if:recommendation,'.RequestAction::RecommendedRejection->value, 'nullable', 'string', 'max:2000'],
            'note_visibility' => ['required', Rule::in([CommentVisibility::AllParties->value, CommentVisibility::ReviewingOfficers->value])],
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
            'officer_id.required' => 'Choose the officer to send the request to.',
            'officer_id.in' => 'This officer cannot review requests of this kind from this staff member.',
            'note.required_if' => 'Say why you recommend rejecting the request.',
        ];
    }

    /**
     * The recommendation.
     */
    public function recommendation(): RequestAction
    {
        return RequestAction::from($this->string('recommendation')->toString());
    }

    /**
     * The officer to forward the request to.
     */
    public function nextOfficer(): User
    {
        return User::query()->findOrFail($this->integer('officer_id'));
    }
}

<?php

namespace App\Http\Requests;

use App\Actions\Requests\FindEligibleOfficers;
use App\Enums\CommentVisibility;
use App\Enums\RequestAction;
use App\Models\LeaveRequest;
use App\Models\RequestEvent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRequestCommentRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. A clarification
     * request always needs a response, so it must be addressed to someone:
     * the applicant or chosen officers. Only comments addressed to someone
     * can require a response.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var LeaveRequest $leaveRequest */
        $leaveRequest = $this->route('leaveRequest');
        $isClarification = $this->boolean('is_clarification');

        return [
            'body' => ['required', 'string', 'max:2000'],
            'is_clarification' => ['boolean'],
            'visibility' => ['required', Rule::enum(CommentVisibility::class)->only($isClarification
                ? [CommentVisibility::Applicant, CommentVisibility::RecommendingOfficer, CommentVisibility::SelectedOfficers]
                : CommentVisibility::cases())],
            'recipient_ids' => ['exclude_unless:visibility,'.CommentVisibility::SelectedOfficers->value, 'required', 'array', 'min:1'],
            'recipient_ids.*' => ['integer', Rule::in(app(FindEligibleOfficers::class)->handle($leaveRequest, $this->user())->pluck('id')->all())],
            'allows_replies' => ['boolean'],
            'response_required' => ['boolean'],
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
            'body.required' => 'Write the comment.',
            'visibility.enum' => $this->isClarification()
                ? 'Ask the applicant, the recommending officer or chosen officers for clarification.'
                : 'Choose who can see the comment.',
            'recipient_ids.required' => 'Choose at least one officer.',
            'recipient_ids.*.in' => 'One of the chosen officers cannot review this request.',
        ];
    }

    /**
     * Refuse "recommending officer only" when no one forwarded the request to
     * the commenting officer, and a required response from no one in
     * particular.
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

                if ($this->visibility() === CommentVisibility::RecommendingOfficer && $this->recommendingOfficerId() === null) {
                    $validator->errors()->add('visibility', 'No officer has recommended this request to you.');
                } elseif ($this->responseRequired() && ! $this->visibility()->isAddressed()) {
                    $validator->errors()->add('response_required', 'A response can only be required from the applicant, the recommending officer or selected officers.');
                }
            },
        ];
    }

    /**
     * Who may see the comment.
     */
    public function visibility(): CommentVisibility
    {
        return CommentVisibility::from($this->string('visibility')->toString());
    }

    /**
     * Whether this is a request for clarification.
     */
    public function isClarification(): bool
    {
        return $this->boolean('is_clarification');
    }

    /**
     * Whether the people addressed must respond. Clarification requests
     * always need a response.
     */
    public function responseRequired(): bool
    {
        return $this->isClarification() || $this->boolean('response_required');
    }

    /**
     * The people the comment is addressed to, for "recommending officer
     * only" and "selected officers".
     *
     * @return list<int>
     */
    public function recipientIds(): array
    {
        return match ($this->visibility()) {
            CommentVisibility::SelectedOfficers => array_values(array_unique(array_map(intval(...), $this->validated('recipient_ids')))),
            CommentVisibility::RecommendingOfficer => [$this->recommendingOfficerId()],
            default => [],
        };
    }

    /**
     * The officer who most recently forwarded the request to the commenting
     * officer.
     */
    private function recommendingOfficerId(): ?int
    {
        /** @var LeaveRequest $leaveRequest */
        $leaveRequest = $this->route('leaveRequest');

        return $leaveRequest->events
            ->filter(fn (RequestEvent $event): bool => $event->forwarded_to_id === $this->user()->id
                && $event->action !== RequestAction::Submitted
                && $event->user_id !== null)
            ->last()
            ?->user_id;
    }
}

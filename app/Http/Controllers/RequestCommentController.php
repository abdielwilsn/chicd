<?php

namespace App\Http\Controllers;

use App\Actions\Requests\CommentOnRequest;
use App\Enums\RequestAction;
use App\Http\Requests\StoreRequestCommentRequest;
use App\Http\Requests\StoreRequestReplyRequest;
use App\Models\LeaveRequest;
use App\Models\RequestEvent;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class RequestCommentController extends Controller
{
    /**
     * Add an officer's comment or clarification request, seen only by the
     * parties chosen.
     */
    public function store(StoreRequestCommentRequest $request, CommentOnRequest $commentOnRequest, LeaveRequest $leaveRequest): RedirectResponse
    {
        $commentOnRequest->handle(
            $leaveRequest,
            $request->user(),
            $request->string('body')->trim()->toString(),
            $request->visibility(),
            $request->recipientIds(),
            $request->boolean('allows_replies'),
            $request->responseRequired(),
            $request->isClarification(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => $request->isClarification() ? __('Clarification requested.') : __('Comment added.')]);

        return back();
    }

    /**
     * Reply to a comment or clarification request that allows replies, by
     * anyone who may see it: the applicant or an officer.
     */
    public function reply(StoreRequestReplyRequest $request, CommentOnRequest $commentOnRequest, LeaveRequest $leaveRequest, RequestEvent $requestEvent): RedirectResponse
    {
        abort_unless($requestEvent->leave_request_id === $leaveRequest->id, 404);

        $requestEvent->setRelation('leaveRequest', $leaveRequest->load('events.recipients'));

        abort_unless($requestEvent->isVisibleTo($request->user()), 404);
        abort_unless($requestEvent->parent_id === null
            && $requestEvent->allows_replies
            && ! $requestEvent->action->isStep()
            && $requestEvent->action !== RequestAction::Replied, 403, 'Replies are not allowed here.');

        $commentOnRequest->reply($requestEvent, $request->user(), $request->string('body')->trim()->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Reply sent.')]);

        return back();
    }
}

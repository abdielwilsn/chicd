<?php

namespace App\Actions\Requests;

use App\Enums\CommentVisibility;
use App\Enums\LeaveStatus;
use App\Enums\RequestAction;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\RequestActivity;
use Illuminate\Support\Facades\DB;

/**
 * Records an officer's final decision, which every party can see, and tells
 * the applicant.
 */
class DecideRequest
{
    public function handle(LeaveRequest $leaveRequest, User $officer, LeaveStatus $status, ?string $note): void
    {
        DB::transaction(function () use ($leaveRequest, $officer, $status, $note): void {
            $leaveRequest->decide($status, $officer, $note);

            $event = $leaveRequest->events()->make([
                'action' => $status === LeaveStatus::Approved ? RequestAction::Approved : RequestAction::Declined,
                'body' => $note,
                'visibility' => CommentVisibility::AllParties,
            ]);
            $event->user_id = $officer->id;
            $event->save();
        });

        $leaveRequest->user->notify(new RequestActivity($leaveRequest, RequestActivity::Decided, $officer));
    }
}

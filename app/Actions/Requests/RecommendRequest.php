<?php

namespace App\Actions\Requests;

use App\Enums\CommentVisibility;
use App\Enums\RequestAction;
use App\Models\LeaveRequest;
use App\Models\RequestEvent;
use App\Models\User;
use App\Notifications\RequestActivity;
use Illuminate\Support\Facades\DB;

/**
 * Records an officer's recommendation and forwards the request to the next
 * officer, who is told. The recommendation's note is seen by the parties the
 * officer chose; the applicant only learns that the request moved on.
 */
class RecommendRequest
{
    public function handle(LeaveRequest $leaveRequest, User $officer, RequestAction $recommendation, User $nextOfficer, ?string $note, CommentVisibility $noteVisibility): RequestEvent
    {
        $event = DB::transaction(function () use ($leaveRequest, $officer, $recommendation, $nextOfficer, $note, $noteVisibility): RequestEvent {
            $event = $leaveRequest->events()->make([
                'action' => $recommendation,
                'body' => $note,
                'forwarded_to_id' => $nextOfficer->id,
                'visibility' => $noteVisibility,
            ]);
            $event->user_id = $officer->id;
            $event->save();

            $leaveRequest->forceFill(['current_officer_id' => $nextOfficer->id])->save();

            return $event;
        });

        $nextOfficer->notify(new RequestActivity($leaveRequest, RequestActivity::Assigned, $officer));

        return $event;
    }
}

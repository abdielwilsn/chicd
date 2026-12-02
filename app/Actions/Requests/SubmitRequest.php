<?php

namespace App\Actions\Requests;

use App\Enums\CommentVisibility;
use App\Enums\Permission;
use App\Enums\RequestAction;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\RequestActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Records a staff member's request and sends it to their line manager (or
 * else their technical supervisor). With neither, it waits for any officer
 * with authority to approve requests of its kind from them, who are told.
 */
class SubmitRequest
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $applicant, array $attributes): LeaveRequest
    {
        $firstOfficer = $this->firstOfficer($applicant);

        $leaveRequest = DB::transaction(function () use ($applicant, $attributes, $firstOfficer): LeaveRequest {
            $leaveRequest = $applicant->leaveRequests()->make($attributes);
            $leaveRequest->current_officer_id = $firstOfficer?->id;
            $leaveRequest->save();

            $event = $leaveRequest->events()->make([
                'action' => RequestAction::Submitted,
                'forwarded_to_id' => $firstOfficer?->id,
                'visibility' => CommentVisibility::AllParties,
            ]);
            $event->user_id = $applicant->id;
            $event->save();

            return $leaveRequest;
        });

        $recipients = $firstOfficer
            ? collect([$firstOfficer])
            : User::query()->whereNull('deactivated_at')->whereKeyNot($applicant->id)->get()
                ->filter(fn (User $user): bool => $user->hasPermission(Permission::approveFor($leaveRequest->category)) && $user->canAccessStaffMember($applicant));

        Notification::send($recipients, new RequestActivity($leaveRequest, RequestActivity::Assigned, $applicant));

        return $leaveRequest;
    }

    /**
     * The officer a request goes to first, if any.
     */
    private function firstOfficer(User $applicant): ?User
    {
        foreach ([$applicant->lineManager, $applicant->supervisor] as $officer) {
            if ($officer !== null && $officer->isActive() && ! $officer->is($applicant)) {
                return $officer;
            }
        }

        return null;
    }
}

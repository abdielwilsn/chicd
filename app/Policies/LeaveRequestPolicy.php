<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who may see and act on a leave, absence or permission request. Someone
 * with no part in a request is told it does not exist, so staff cannot
 * discover which requests exist.
 */
class LeaveRequestPolicy
{
    /**
     * Determine whether the user can see the request: the applicant, or an
     * officer taking part in reviewing it.
     */
    public function view(User $user, LeaveRequest $leaveRequest): Response
    {
        return $leaveRequest->user_id === $user->id || $leaveRequest->isOfficerOn($user)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can open the request as the applicant.
     */
    public function viewOwn(User $user, LeaveRequest $leaveRequest): Response
    {
        return $leaveRequest->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can open the request as a reviewing
     * officer.
     */
    public function review(User $user, LeaveRequest $leaveRequest): Response
    {
        return $leaveRequest->isOfficerOn($user)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can recommend the request and forward it.
     */
    public function recommend(User $user, LeaveRequest $leaveRequest): bool
    {
        return $leaveRequest->canBeRecommendedBy($user);
    }

    /**
     * Determine whether the user can approve or decline the request.
     */
    public function decide(User $user, LeaveRequest $leaveRequest): bool
    {
        return $leaveRequest->canBeDecidedBy($user);
    }

    /**
     * Determine whether the user can comment or ask for clarification as an
     * officer.
     */
    public function comment(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->isActive() && $leaveRequest->isOfficerOn($user);
    }

    /**
     * Determine whether the user can cancel the request.
     */
    public function cancel(User $user, LeaveRequest $leaveRequest): Response
    {
        return $leaveRequest->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}

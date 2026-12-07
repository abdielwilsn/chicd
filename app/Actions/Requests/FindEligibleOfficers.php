<?php

namespace App\Actions\Requests;

use App\Enums\Permission;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The officers a request can be forwarded to or a comment addressed to:
 * active staff with authority to recommend or approve requests of its kind
 * from the applicant, and the applicant's line manager and supervisor. Never
 * the applicant.
 */
class FindEligibleOfficers
{
    /**
     * @return Collection<int, User>
     */
    public function handle(LeaveRequest $leaveRequest, ?User $except = null): Collection
    {
        $applicant = $leaveRequest->user;
        $recommend = Permission::recommendFor($leaveRequest->category);
        $approve = Permission::approveFor($leaveRequest->category);

        return User::query()
            ->whereNull('deactivated_at')
            ->whereKeyNot($applicant->id)
            ->when($except, fn ($query) => $query->whereKeyNot($except->id))
            ->with('department:id,name')
            ->orderBy('name')
            ->get()
            ->filter(fn (User $user): bool => $user->id === $applicant->line_manager_id
                || $user->id === $applicant->supervisor_id
                || (($user->hasPermission($recommend) || $user->hasPermission($approve)) && $user->canAccessStaffMember($applicant)))
            ->values();
    }

    /**
     * The officers as options for the searchable picker, saying which of
     * them can give the final decision.
     *
     * @return list<array{id: int, name: string, detail: string}>
     */
    public function options(LeaveRequest $leaveRequest, ?User $except = null): array
    {
        $approve = Permission::approveFor($leaveRequest->category);

        return $this->handle($leaveRequest, $except)
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'detail' => collect([
                    $user->staff_number,
                    $user->job_title,
                    $user->department?->name,
                    $user->hasPermission($approve) && $user->canAccessStaffMember($leaveRequest->user) ? 'Can approve' : 'Can recommend',
                ])->filter()->implode(' · '),
            ])
            ->all();
    }
}

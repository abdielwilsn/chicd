<?php

namespace App\Models;

use App\Enums\CommentVisibility;
use App\Enums\RequestAction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One entry in a request's history: a step (submitted, recommended,
 * decided), a comment, a clarification request or a reply, with who may see
 * it. Every page, notification and download reads it through isVisibleTo().
 *
 * @property int $id
 * @property int $leave_request_id
 * @property int|null $user_id
 * @property int|null $parent_id
 * @property RequestAction $action
 * @property string|null $body
 * @property int|null $forwarded_to_id
 * @property CommentVisibility $visibility
 * @property bool $allows_replies
 * @property bool $response_required
 * @property CarbonImmutable|null $responded_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['action', 'body', 'forwarded_to_id', 'visibility', 'allows_replies', 'response_required'])]
class RequestEvent extends Model
{
    /**
     * Whether someone may read the entry in full. A reply is visible to
     * whoever can see what it replies to. The author always sees their own.
     */
    public function isVisibleTo(User $viewer): bool
    {
        if ($this->user_id === $viewer->id) {
            return true;
        }

        if ($this->parent_id !== null) {
            return $this->parent->isVisibleTo($viewer);
        }

        $request = $this->leaveRequest;
        $isApplicant = $request->user_id === $viewer->id;

        return match ($this->visibility) {
            CommentVisibility::AllParties => $isApplicant || $request->isOfficerOn($viewer),
            CommentVisibility::ReviewingOfficers => ! $isApplicant && $request->isOfficerOn($viewer),
            CommentVisibility::Applicant => $isApplicant,
            CommentVisibility::RecommendingOfficer, CommentVisibility::SelectedOfficers => $this->recipients->contains('id', $viewer->id),
        };
    }

    /**
     * The people the entry is addressed to, besides its author: the applicant
     * for "applicant only", the chosen officers for "recommending officer"
     * and "selected officers". Nobody in particular otherwise.
     *
     * @return list<int>
     */
    public function addresseeIds(): array
    {
        return match ($this->visibility) {
            CommentVisibility::Applicant => [$this->leaveRequest->user_id],
            CommentVisibility::RecommendingOfficer, CommentVisibility::SelectedOfficers => $this->recipients->pluck('id')->all(),
            default => [],
        };
    }

    /**
     * Whether someone has been asked to respond and has not yet.
     */
    public function isAwaitingResponseFrom(User $user): bool
    {
        return $this->response_required
            && $this->responded_at === null
            && in_array($user->id, $this->addresseeIds(), true);
    }

    /**
     * The request the entry belongs to.
     *
     * @return BelongsTo<LeaveRequest, $this>
     */
    public function leaveRequest(): BelongsTo
    {
        return $this->belongsTo(LeaveRequest::class);
    }

    /**
     * Who made the entry.
     *
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The officer a recommendation or submission sent the request to.
     *
     * @return BelongsTo<User, $this>
     */
    public function forwardedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'forwarded_to_id');
    }

    /**
     * The entry this one replies to.
     *
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Replies to the entry, oldest first.
     *
     * @return HasMany<self, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->oldest()->oldest('id');
    }

    /**
     * The people an addressed entry is for.
     *
     * @return BelongsToMany<User, $this>
     */
    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'request_event_recipients');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => RequestAction::class,
            'visibility' => CommentVisibility::class,
            'allows_replies' => 'boolean',
            'response_required' => 'boolean',
            'responded_at' => 'datetime',
        ];
    }
}

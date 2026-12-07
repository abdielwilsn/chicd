<?php

namespace App\Models;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\Permission;
use App\Enums\RequestCategory;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\LeaveRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A request a staff member sends for approval: leave, absence, or permission
 * (for example, to leave early). It goes to their line manager first, then
 * from officer to officer by recommendation until an officer with the
 * authority approves or declines it. Approved leave and absence stop the
 * working days they cover counting as absences; approved permission excuses
 * lateness on its days.
 *
 * @property int $id
 * @property int $user_id
 * @property RequestCategory $category
 * @property LeaveType|null $type Leave only
 * @property string|null $custom_type The name of "Other" leave, such as "Conference attendance"
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property string|null $starts_at_time Permission only, HH:MM
 * @property string|null $ends_at_time Permission only, HH:MM
 * @property string|null $reason
 * @property LeaveStatus $status
 * @property int|null $current_officer_id The officer the request is with while under review
 * @property int|null $decided_by
 * @property CarbonImmutable|null $decided_at
 * @property string|null $decision_note
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['category', 'type', 'custom_type', 'starts_on', 'ends_on', 'starts_at_time', 'ends_at_time', 'reason'])]
class LeaveRequest extends Model
{
    /** @use HasFactory<LeaveRequestFactory> */
    use HasFactory;

    /**
     * A new request waits for a decision, before it is saved.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'category' => 'leave',
        'status' => LeaveStatus::Pending->value,
    ];

    /**
     * Whether an admin has not decided on the request yet.
     */
    public function isPending(): bool
    {
        return $this->status === LeaveStatus::Pending;
    }

    /**
     * Record an officer's final decision. The request is no longer with
     * anyone.
     */
    public function decide(LeaveStatus $status, User $officer, ?string $note): void
    {
        $this->forceFill([
            'status' => $status,
            'decided_by' => $officer->id,
            'decided_at' => now(),
            'decision_note' => $note,
            'current_officer_id' => null,
        ])->save();
    }

    /**
     * What was asked for, such as "Annual leave", "Conference attendance"
     * (other leave named by the staff member), "Absence" or "Permission
     * (10:00–12:00)".
     */
    public function typeLabel(): string
    {
        return match ($this->category) {
            RequestCategory::Leave => $this->type === LeaveType::Other && $this->custom_type
                ? $this->custom_type
                : ($this->type?->label() ?? 'Leave'),
            RequestCategory::Absence => 'Absence',
            RequestCategory::Permission => $this->starts_at_time && $this->ends_at_time
                ? "Permission ({$this->starts_at_time}–{$this->ends_at_time})"
                : 'Permission',
        };
    }

    /**
     * A short reference for the request, such as "LV-000042", used on the
     * decision record.
     */
    public function reference(): string
    {
        $prefix = match ($this->category) {
            RequestCategory::Leave => 'LV',
            RequestCategory::Absence => 'AB',
            RequestCategory::Permission => 'PM',
        };

        return sprintf('%s-%06d', $prefix, $this->id);
    }

    /**
     * Whether someone takes part in reviewing the request: the officer it is
     * with, anyone it has been with or who has acted or been addressed on
     * it, the applicant's line manager and supervisor, and administrators
     * whose permissions cover requests of its kind from the applicant. Never
     * the applicant.
     */
    public function isOfficerOn(User $user): bool
    {
        if ($user->id === $this->user_id) {
            return false;
        }

        return $this->current_officer_id === $user->id
            || $this->user->line_manager_id === $user->id
            || $this->user->supervisor_id === $user->id
            || $this->events->contains(fn (RequestEvent $event): bool => $event->user_id === $user->id
                || $event->forwarded_to_id === $user->id
                || $event->recipients->contains('id', $user->id))
            || $this->isOverseenBy($user);
    }

    /**
     * Whether an administrator's permissions cover requests of this kind from
     * the applicant: reviewing all requests, or recommending or approving
     * this kind.
     */
    public function isOverseenBy(User $user): bool
    {
        return ($user->hasPermission(Permission::ReviewRequests)
            || $user->hasPermission(Permission::recommendFor($this->category))
            || $user->hasPermission(Permission::approveFor($this->category)))
            && $user->canAccessStaffMember($this->user);
    }

    /**
     * Whether someone may give the final decision: an officer with the
     * authority to approve requests of this kind from the applicant.
     */
    public function canBeDecidedBy(User $user): bool
    {
        return $this->isPending()
            && $user->id !== $this->user_id
            && $user->isActive()
            && $user->hasPermission(Permission::approveFor($this->category))
            && $user->canAccessStaffMember($this->user);
    }

    /**
     * Whether someone may recommend the request and forward it: the officer
     * it is with, or an officer with authority over requests of this kind
     * from the applicant.
     */
    public function canBeRecommendedBy(User $user): bool
    {
        return $this->isPending()
            && $user->id !== $this->user_id
            && $user->isActive()
            && ($this->current_officer_id === $user->id
                || (($user->hasPermission(Permission::recommendFor($this->category)) || $user->hasPermission(Permission::approveFor($this->category)))
                    && $user->canAccessStaffMember($this->user)));
    }

    /**
     * Requests that are waiting for a decision or approved, which a new
     * request must not overlap.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereIn('status', [LeaveStatus::Pending, LeaveStatus::Approved]);
    }

    /**
     * Requests of one kind.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inCategory(Builder $query, RequestCategory $category): void
    {
        $query->where('category', $category);
    }

    /**
     * Requests from staff within an administrator's reach.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function fromStaffAccessibleBy(Builder $query, User $viewer): void
    {
        $query->whereHas('user', fn (Builder $query) => $query->accessibleBy($viewer));
    }

    /**
     * Approved requests.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('status', LeaveStatus::Approved);
    }

    /**
     * Requests covering any day from the first to the last date given.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function overlapping(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->whereDate('starts_on', '<=', $to->toDateString())->whereDate('ends_on', '>=', $from->toDateString());
    }

    /**
     * The staff member who asked for leave.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The officer the request is with while under review.
     *
     * @return BelongsTo<User, $this>
     */
    public function currentOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_officer_id');
    }

    /**
     * The request's history, oldest first.
     *
     * @return HasMany<RequestEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(RequestEvent::class)->oldest()->oldest('id');
    }

    /**
     * The officer who approved or declined the request.
     *
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => RequestCategory::class,
            'type' => LeaveType::class,
            'status' => LeaveStatus::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
            'decided_at' => 'datetime',
        ];
    }
}

<?php

namespace App\Models;

use App\Concerns\EncryptsAmounts;
use App\Enums\EmploymentType;
use App\Enums\Permission;
use App\Enums\StaffCategory;
use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $staff_number
 * @property int|null $department_id
 * @property int|null $line_manager_id
 * @property int|null $supervisor_id
 * @property int|null $timesheet_reviewer_id
 * @property string|null $job_title
 * @property EmploymentType|null $employment_type
 * @property StaffCategory|null $staff_category
 * @property CarbonImmutable|null $employment_started_on
 * @property UserRole $role
 * @property list<string>|null $permissions
 * @property array<string, array{start: string, end: string}|null>|null $work_schedule Weekly hours keyed by ISO day; null for the organisation's hours
 * @property int|null $monthly_salary Kobo, encrypted at rest
 * @property CarbonImmutable|null $deactivated_at
 * @property int|null $deactivated_by
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'monthly_salary'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use EncryptsAmounts, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Whether the user is an administrator of any level.
     */
    public function isAdmin(): bool
    {
        return $this->role !== UserRole::Staff;
    }

    /**
     * Whether the user has complete access to the system: the Owner and
     * Chief Admins.
     */
    public function hasFullAccess(): bool
    {
        return $this->role->hasFullAccess();
    }

    /**
     * Whether the user is the Owner.
     */
    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    /**
     * Whether the user may do something. The Owner and Chief Admins may do
     * everything; other administrators only what they were given.
     */
    public function hasPermission(Permission $permission): bool
    {
        return match ($this->role) {
            UserRole::Owner, UserRole::ChiefAdmin => true,
            UserRole::Admin => in_array($permission->value, $this->permissions ?? [], true),
            UserRole::Staff => false,
        };
    }

    /**
     * The access levels the user may give an account: every level for the
     * Owner, every level but Owner for a Chief Admin, and Staff or
     * Administrator for an administrator who manages permissions.
     *
     * @return list<UserRole>
     */
    public function assignableRoles(): array
    {
        return match (true) {
            $this->isOwner() => UserRole::cases(),
            $this->hasFullAccess() => [UserRole::Staff, UserRole::Admin, UserRole::ChiefAdmin],
            $this->hasPermission(Permission::ManagePermissions) => [UserRole::Staff, UserRole::Admin],
            default => [UserRole::Staff],
        };
    }

    /**
     * Whether the user's level lets them change, disable or demote the
     * member's account. Only an Owner can change an Owner account, and only
     * the Owner or a Chief Admin can change a Chief Admin's. Permissions
     * decide the rest.
     */
    public function canManageAccountOf(self $member): bool
    {
        return match ($member->role) {
            UserRole::Owner => $this->isOwner(),
            UserRole::ChiefAdmin => $this->hasFullAccess(),
            default => true,
        };
    }

    /**
     * Why the user may not change the member's account, or null when they
     * may.
     */
    public function protectedAccountReason(self $member): ?string
    {
        if ($this->canManageAccountOf($member)) {
            return null;
        }

        return $member->isOwner()
            ? 'The Owner account is protected. Only an Owner can change, disable or demote it.'
            : 'Only a Chief Admin or the Owner can change a Chief Admin\'s account.';
    }

    /**
     * Every permission the user has, as values.
     *
     * @return list<string>
     */
    public function grantedPermissions(): array
    {
        return array_values(array_map(
            fn (Permission $permission): string => $permission->value,
            array_filter(Permission::cases(), fn (Permission $permission): bool => $this->hasPermission($permission)),
        ));
    }

    /**
     * The units whose staff the user looks after: the one they belong to and
     * any they head.
     *
     * @return list<int>
     */
    public function unitDepartmentIds(): array
    {
        return once(fn (): array => Department::query()
            ->where('head_id', $this->id)
            ->pluck('id')
            ->push($this->department_id)
            ->filter()
            ->unique()
            ->values()
            ->all());
    }

    /**
     * Whether the user's administrative permissions reach a staff member:
     * everyone with the "All units" permission, otherwise the staff in their
     * units and the staff who report to them.
     */
    public function canAccessStaffMember(self $member): bool
    {
        return $this->hasPermission(Permission::AccessAllUnits)
            || $member->is($this)
            || $member->line_manager_id === $this->id
            || $member->supervisor_id === $this->id
            || ($member->department_id !== null && in_array($member->department_id, $this->unitDepartmentIds(), true));
    }

    /**
     * Whether the person can sign in. A staff member who leaves is
     * deactivated rather than deleted, so their attendance records and
     * timesheets are kept.
     */
    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    /**
     * Current monthly salary in kobo, encrypted at rest and hidden from
     * serialization so it never reaches a staff member's browser. Admins
     * only.
     *
     * @return Attribute<int|null, int|null>
     */
    protected function monthlySalary(): Attribute
    {
        return self::encryptedAmount();
    }

    /**
     * Staff whose records belong in a month: everyone still active, and
     * anyone who left during or after that month.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function employedDuring(Builder $query, CarbonInterface $month): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('deactivated_at')->orWhere('deactivated_at', '>=', $month->utc()));
    }

    /**
     * The organisation's weekly hours on a date (today unless given), keyed by
     * ISO day number (1 = Monday), with null for a day that is not worked.
     *
     * @return array<int, array{start: string, end: string}|null>
     */
    public static function organisationSchedule(?string $date = null): array
    {
        ['days' => $days, 'start' => $start, 'end' => $end] = SiteSetting::workingHoursOn($date ?? now(config('chicd.timezone'))->toDateString());
        $hours = ['start' => $start, 'end' => $end];

        $schedule = [];
        foreach (range(1, 7) as $day) {
            $schedule[$day] = in_array($day, $days, true) ? $hours : null;
        }

        return $schedule;
    }

    /**
     * The staff member's weekly hours, keyed by ISO day number (1 = Monday),
     * with null for a day they do not work: their own hours, or else the
     * organisation's on a date (today unless given).
     *
     * @return array<int, array{start: string, end: string}|null>
     */
    public function weeklySchedule(?string $date = null): array
    {
        if ($this->work_schedule === null) {
            return self::organisationSchedule($date);
        }

        $schedule = [];
        foreach (range(1, 7) as $day) {
            $schedule[$day] = $this->work_schedule[(string) $day] ?? null;
        }

        return $schedule;
    }

    /**
     * Staff within reach of an administrator's permissions. See
     * canAccessStaffMember().
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function accessibleBy(Builder $query, self $viewer): void
    {
        if ($viewer->hasPermission(Permission::AccessAllUnits)) {
            return;
        }

        $query->where(fn (Builder $query) => $query
            ->whereKey($viewer->id)
            ->orWhere('line_manager_id', $viewer->id)
            ->orWhere('supervisor_id', $viewer->id)
            ->orWhereIn('department_id', $viewer->unitDepartmentIds()));
    }

    /**
     * The unit the staff member belongs to.
     *
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * The staff member's line manager (administrative reporting).
     *
     * @return BelongsTo<self, $this>
     */
    public function lineManager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'line_manager_id');
    }

    /**
     * The staff member's technical supervisor.
     *
     * @return BelongsTo<self, $this>
     */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supervisor_id');
    }

    /**
     * The officer assigned to review the staff member's timesheets, when it
     * is not their line manager.
     *
     * @return BelongsTo<self, $this>
     */
    public function timesheetReviewer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'timesheet_reviewer_id');
    }

    /**
     * Who reviews, approves and submits the staff member's timesheets: the
     * officer assigned, otherwise their line manager.
     */
    public function timesheetReviewerId(): ?int
    {
        return $this->timesheet_reviewer_id ?? $this->line_manager_id;
    }

    /**
     * Whether this user may review, return, approve and submit the member's
     * timesheets: as their reviewing officer, or as an administrator who
     * reviews timesheets for the member's unit. Nobody reviews their own.
     */
    public function canReviewTimesheetsOf(self $member): bool
    {
        if ($member->is($this)) {
            return false;
        }

        return $member->timesheetReviewerId() === $this->id
            || ($this->hasPermission(Permission::ReviewAttendance) && $this->canAccessStaffMember($member));
    }

    /**
     * Whether this user may approve or decline the member's office sessions
     * that were flagged for being outside an approved location: as their
     * supervisor, or as anyone who reviews their timesheets. Nobody reviews
     * their own.
     */
    public function canReviewLocationOf(self $member): bool
    {
        if ($member->is($this) || ! $this->isActive()) {
            return false;
        }

        return $member->supervisor_id === $this->id || $this->canReviewTimesheetsOf($member);
    }

    /**
     * Staff whose flagged office sessions the officer reviews: those they
     * supervise, those whose timesheets they review, and, for administrators
     * who review attendance, the staff within their reach.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function locationsReviewedBy(Builder $query, self $officer): void
    {
        $query->whereKeyNot($officer->id);

        if ($officer->hasPermission(Permission::ReviewAttendance) && $officer->hasPermission(Permission::AccessAllUnits)) {
            return;
        }

        $query->where(function (Builder $query) use ($officer): void {
            $query->where('supervisor_id', $officer->id)
                ->orWhere(fn (Builder $query) => $query->timesheetsReviewedBy($officer));

            if ($officer->hasPermission(Permission::ReviewAttendance)) {
                $query->orWhere(fn (Builder $query) => $query->accessibleBy($officer));
            }
        });
    }

    /**
     * Staff whose timesheets the officer reviews as their reviewing officer.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function timesheetsReviewedBy(Builder $query, self $officer): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('timesheet_reviewer_id', $officer->id)
            ->orWhere(fn (Builder $query) => $query->whereNull('timesheet_reviewer_id')->where('line_manager_id', $officer->id)));
    }

    /**
     * The admin who deactivated the account.
     *
     * @return BelongsTo<self, $this>
     */
    public function deactivatedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'deactivated_by');
    }

    /**
     * Office sessions recorded by the user.
     *
     * @return HasMany<OfficeAttendance, $this>
     */
    public function officeAttendances(): HasMany
    {
        return $this->hasMany(OfficeAttendance::class);
    }

    /**
     * Field activities recorded by the user.
     *
     * @return HasMany<FieldActivity, $this>
     */
    public function fieldActivities(): HasMany
    {
        return $this->hasMany(FieldActivity::class);
    }

    /**
     * The user's monthly timesheets that have been reviewed.
     *
     * @return HasMany<Timesheet, $this>
     */
    public function timesheets(): HasMany
    {
        return $this->hasMany(Timesheet::class);
    }

    /**
     * Requests the user has made to correct their attendance.
     *
     * @return HasMany<CorrectionRequest, $this>
     */
    public function correctionRequests(): HasMany
    {
        return $this->hasMany(CorrectionRequest::class);
    }

    /**
     * Leave the user has asked for.
     *
     * @return HasMany<LeaveRequest, $this>
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * The user's monthly pay records. Admins only.
     *
     * @return HasMany<PayrollRecord, $this>
     */
    public function payrollRecords(): HasMany
    {
        return $this->hasMany(PayrollRecord::class);
    }

    /**
     * How each deduction applies to the staff member. Admins only.
     *
     * @return HasMany<StaffDeduction, $this>
     */
    public function staffDeductions(): HasMany
    {
        return $this->hasMany(StaffDeduction::class);
    }

    /**
     * Approved work locations assigned to the staff member, besides the
     * locations open to everyone.
     *
     * @return BelongsToMany<Office, $this>
     */
    public function workLocations(): BelongsToMany
    {
        return $this->belongsToMany(Office::class)->withTimestamps();
    }

    /**
     * Days on which the staff member's hours differ from their weekly hours.
     *
     * @return HasMany<WorkScheduleException, $this>
     */
    public function workScheduleExceptions(): HasMany
    {
        return $this->hasMany(WorkScheduleException::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'role' => UserRole::class,
            'permissions' => 'array',
            'employment_type' => EmploymentType::class,
            'staff_category' => StaffCategory::class,
            'employment_started_on' => 'date',
            'work_schedule' => 'array',
            'deactivated_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}

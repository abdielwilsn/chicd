<?php

namespace App\Models;

use App\Concerns\EncryptsAmounts;
use App\Enums\EmploymentType;
use App\Enums\Permission;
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
     * Whether the user is an administrator of either level.
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin || $this->role === UserRole::SuperAdmin;
    }

    /**
     * Whether the user has complete access to the system.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    /**
     * Whether the user may do something. Super administrators may do
     * everything; restricted administrators only what they were given.
     */
    public function hasPermission(Permission $permission): bool
    {
        return match ($this->role) {
            UserRole::SuperAdmin => true,
            UserRole::Admin => in_array($permission->value, $this->permissions ?? [], true),
            UserRole::Staff => false,
        };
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
     * The organisation's weekly hours, keyed by ISO day number (1 = Monday),
     * with null for a day that is not worked.
     *
     * @return array<int, array{start: string, end: string}|null>
     */
    public static function organisationSchedule(): array
    {
        $days = config('chicd.working_hours.days');
        $hours = ['start' => config('chicd.working_hours.start'), 'end' => config('chicd.working_hours.end')];

        $schedule = [];
        foreach (range(1, 7) as $day) {
            $schedule[$day] = in_array($day, $days, true) ? $hours : null;
        }

        return $schedule;
    }

    /**
     * The staff member's weekly hours, keyed by ISO day number (1 = Monday),
     * with null for a day they do not work: their own hours, or else the
     * organisation's.
     *
     * @return array<int, array{start: string, end: string}|null>
     */
    public function weeklySchedule(): array
    {
        if ($this->work_schedule === null) {
            return self::organisationSchedule();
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
            'employment_started_on' => 'date',
            'work_schedule' => 'array',
            'deactivated_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}

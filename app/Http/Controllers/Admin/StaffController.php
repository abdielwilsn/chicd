<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Staff\DeactivateStaffMember;
use App\Actions\Staff\InviteStaffMember;
use App\Enums\DeductionMethod;
use App\Enums\EmploymentType;
use App\Enums\Permission;
use App\Enums\StaffCategory;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeleteStaffMemberRequest;
use App\Http\Requests\Admin\StoreStaffMemberRequest;
use App\Http\Requests\Admin\UpdateStaffMemberRequest;
use App\Http\Requests\Admin\UpdateStaffSalaryRequest;
use App\Http\Resources\AdminStaffMemberResource;
use App\Models\DeductionType;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    /**
     * Current staff within the administrator's reach, administrators first,
     * the staff who have left, most recent first, and what the forms need.
     */
    public function index(Request $request): Response
    {
        $administrator = $request->user();
        $relations = [
            'department:id,name',
            'lineManager:id,name',
            'supervisor:id,name',
            'workScheduleExceptions' => fn ($query) => $query->whereDate('date', '>=', now(config('chicd.timezone'))->subDays(31)->toDateString())->orderBy('date'),
        ];

        if ($administrator->hasPermission(Permission::ViewSalaries)) {
            $relations[] = 'staffDeductions';
        }

        return Inertia::render('admin/staff/Index', [
            'staff' => AdminStaffMemberResource::collection(
                User::query()->accessibleBy($administrator)->whereNull('deactivated_at')->with($relations)
                    ->orderByRaw('case role when ? then 0 when ? then 1 when ? then 2 else 3 end', [UserRole::Owner->value, UserRole::ChiefAdmin->value, UserRole::Admin->value])
                    ->orderBy('name')
                    ->get()
            )->resolve(),
            'formerStaff' => AdminStaffMemberResource::collection(
                User::query()->accessibleBy($administrator)->whereNotNull('deactivated_at')->with([...$relations, 'deactivatedBy:id,name'])->latest('deactivated_at')->get()
            )->resolve(),
            'departments' => Department::query()->with('head:id,name')->withCount(['members' => fn ($query) => $query->whereNull('deactivated_at')])->orderBy('name')->get()
                ->map(fn (Department $department): array => [
                    'id' => $department->id,
                    'name' => $department->name,
                    'head_id' => $department->head_id,
                    'head_name' => $department->head?->name,
                    'members_count' => $department->members_count,
                    'is_mine' => in_array($department->id, $administrator->unitDepartmentIds(), true),
                ]),
            'colleagues' => User::query()->whereNull('deactivated_at')->orderBy('name')->get(['id', 'name', 'staff_number', 'job_title'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'detail' => collect([$user->staff_number, $user->job_title])->filter()->implode(' · '),
                ]),
            'roles' => collect(UserRole::cases())->map(fn (UserRole $role): array => ['value' => $role->value, 'label' => $role->label(), 'description' => $role->description()]),
            'assignableRoles' => array_map(fn (UserRole $role): string => $role->value, $administrator->assignableRoles()),
            'staffCategories' => StaffCategory::options(),
            'categoryCounts' => $this->categoryCounts($administrator),
            'employmentTypes' => collect(EmploymentType::cases())->map(fn (EmploymentType $type): array => ['value' => $type->value, 'label' => $type->label()]),
            'permissionCatalogue' => Permission::catalogue(),
            'organisationSchedule' => User::organisationSchedule(),
            'deductionTypes' => $administrator->hasPermission(Permission::ViewSalaries)
                ? DeductionType::query()->ordered()->get()->map(fn (DeductionType $type): array => ['id' => $type->id, 'name' => $type->name, 'is_statutory' => $type->isStatutory()])
                : [],
            'deductionMethods' => DeductionMethod::options(),
            'today' => now(config('chicd.timezone'))->toDateString(),
        ]);
    }

    /**
     * Add a staff member and email them a link to set their password.
     */
    public function store(StoreStaffMemberRequest $request, InviteStaffMember $inviteStaffMember): RedirectResponse
    {
        $details = $request->staffMemberAttributes();

        $user = $inviteStaffMember->handle(
            $details['name'],
            $details['email'],
            UserRole::from($request->string('role')->toString()),
            [
                ...collect($details)->except(['name', 'email'])->all(),
                'monthly_salary' => $request->salaryInKobo(),
            ],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was added and emailed a link to set their password.', ['name' => $user->name])]);

        return to_route('admin.staff.index');
    }

    /**
     * Change a staff member's account and employment details.
     */
    public function update(UpdateStaffMemberRequest $request, User $user): RedirectResponse
    {
        $user->forceFill($request->staffMemberAttributes())->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name\'s details were saved.', ['name' => $user->name])]);

        return back();
    }

    /**
     * Set a staff member's monthly salary and how each deduction applies to
     * them, used for payroll from the next approval. Pay already approved
     * keeps the salary and deductions it was approved with.
     */
    public function updateSalary(UpdateStaffSalaryRequest $request, User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user): void {
            $user->monthly_salary = $request->salaryInKobo();
            $user->save();

            if (! $request->hasDeductions()) {
                return;
            }

            foreach ($request->deductionSetup() as $typeId => $setup) {
                if ($setup === null) {
                    $user->staffDeductions()->where('deduction_type_id', $typeId)->delete();

                    continue;
                }

                $deduction = $user->staffDeductions()->firstOrNew(['deduction_type_id' => $typeId]);
                $deduction->fill($setup)->save();
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => $request->hasDeductions()
            ? __(':name\'s salary and deductions were saved.', ['name' => $user->name])
            : __(':name\'s salary was saved.', ['name' => $user->name])]);

        return back();
    }

    /**
     * Email a staff member a new link to set their password, for an expired
     * invitation or a forgotten password.
     */
    public function sendPasswordLink(InviteStaffMember $inviteStaffMember, User $user): RedirectResponse
    {
        abort_unless($user->isActive(), 409, 'This account is deactivated. Reactivate it first.');

        $inviteStaffMember->sendInvitation($user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('A link to set a password was emailed to :email.', ['email' => $user->email])]);

        return back();
    }

    /**
     * Deactivate the account of a staff member who has left. They are signed
     * out everywhere and can no longer sign in; their records are kept.
     */
    public function deactivate(Request $request, DeactivateStaffMember $deactivateStaffMember, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['account' => 'You cannot deactivate your own account. Ask another admin to do it.']);
        }

        if (($reason = $request->user()->protectedAccountReason($user)) !== null) {
            throw ValidationException::withMessages(['account' => $reason]);
        }

        abort_unless($user->isActive(), 409, 'This account is already deactivated.');

        $openRecords = $deactivateStaffMember->handle($user, $request->user());

        Inertia::flash('toast', $openRecords === 0
            ? ['type' => 'success', 'message' => __(':name can no longer sign in. Their records have been kept.', ['name' => $user->name])]
            : ['type' => 'warning', 'message' => trans_choice('{1} :name can no longer sign in. They left a clock-in or activity open: close it on their timesheet.|[2,*] :name can no longer sign in. They left :count records open: close them on their timesheet.', $openRecords, ['name' => $user->name])]);

        return back();
    }

    /**
     * Let a returning staff member sign in again.
     */
    public function reactivate(DeactivateStaffMember $deactivateStaffMember, User $user): RedirectResponse
    {
        $deactivateStaffMember->reactivate($user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name can sign in again.', ['name' => $user->name])]);

        return back();
    }

    /**
     * Permanently delete a deactivated account with its attendance,
     * timesheets, requests and payroll. Accounts still in use, and so the
     * administrator's own, must be deactivated first.
     */
    public function destroy(DeleteStaffMemberRequest $request, User $user): RedirectResponse
    {
        abort_if($user->isActive(), 409, 'Deactivate this account before deleting it.');

        DB::transaction(function () use ($user): void {
            $user->notifications()->delete();
            $user->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name\'s account and records were deleted.', ['name' => $user->name])]);

        return back();
    }

    /**
     * How many active staff are in each category, among the staff the
     * administrator can see, with those not yet given one.
     *
     * @return list<array{value: string|null, label: string, count: int}>
     */
    private function categoryCounts(User $administrator): array
    {
        $counts = User::query()->accessibleBy($administrator)->whereNull('deactivated_at')
            ->toBase()
            ->selectRaw('staff_category, count(*) as aggregate')
            ->groupBy('staff_category')
            ->pluck('aggregate', 'staff_category');

        $rows = array_map(fn (StaffCategory $category): array => [
            'value' => $category->value,
            'label' => $category->label(),
            'count' => (int) ($counts[$category->value] ?? 0),
        ], StaffCategory::cases());

        $uncategorised = (int) ($counts[''] ?? 0);

        if ($uncategorised > 0) {
            $rows[] = ['value' => null, 'label' => 'No category yet', 'count' => $uncategorised];
        }

        return $rows;
    }
}

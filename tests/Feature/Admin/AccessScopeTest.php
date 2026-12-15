<?php

use App\Enums\Permission;
use App\Models\Department;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->programmes = Department::factory()->create(['name' => 'Programmes']);
    $this->finance = Department::factory()->create(['name' => 'Finance']);
});

test('the Owner and Chief Admins have every permission, staff none, and other administrators only what they were given', function () {
    $superAdmin = User::factory()->admin()->create();
    $staffMember = User::factory()->create();
    $restricted = User::factory()->restrictedAdmin([Permission::RunPayroll])->create();

    foreach (Permission::cases() as $permission) {
        expect(Gate::forUser($superAdmin)->allows($permission->value))->toBeTrue()
            ->and(Gate::forUser($staffMember)->allows($permission->value))->toBeFalse();
    }

    expect(Gate::forUser($restricted)->allows('payroll.run'))->toBeTrue()
        ->and(Gate::forUser($restricted)->allows('salaries.view'))->toBeTrue()
        ->and(Gate::forUser($restricted)->allows('salaries.configure'))->toBeFalse()
        ->and(Gate::forUser($restricted)->allows('staff.manage'))->toBeFalse();
});

test('a deactivated administrator loses every permission', function () {
    $superAdmin = User::factory()->admin()->create(['deactivated_at' => now()]);

    expect(Gate::forUser($superAdmin)->allows('staff.view'))->toBeFalse();
});

test('a restricted administrator is refused the admin pages they were not given', function (string $routeName, Permission $permission) {
    $administrator = User::factory()->restrictedAdmin([Permission::ViewStaff])->create();

    $this->actingAs($administrator)->get(route($routeName))->assertForbidden();

    $administrator->forceFill(['permissions' => Permission::withImplied([$permission])])->save();

    $this->actingAs($administrator)->get(route($routeName))->assertOk();
})->with([
    'payroll' => ['admin.payroll.index', Permission::ViewSalaries],
    'attendance' => ['admin.attendance.index', Permission::ReviewAttendance],
    'donations' => ['admin.donations.index', Permission::ManageDonations],
    'news' => ['admin.news.index', Permission::EditWebsite],
    'programmes' => ['admin.programmes.index', Permission::ManageProgrammes],
]);

test('a unit head reaches only the staff in their units and the staff who report to them', function () {
    $head = User::factory()->restrictedAdmin([Permission::ViewStaff])->create(['department_id' => $this->finance->id]);
    $this->programmes->update(['head_id' => $head->id]);

    $inHeadedUnit = User::factory()->create(['department_id' => $this->programmes->id]);
    $inOwnUnit = User::factory()->create(['department_id' => $this->finance->id]);
    $directReport = User::factory()->create(['line_manager_id' => $head->id]);
    $outside = User::factory()->create(['department_id' => Department::factory()->create()->id]);

    $this->actingAs($head)->get(route('admin.staff.index'))->assertInertia(fn (Assert $page) => $page
        ->where('staff', fn ($staff) => collect($staff)->pluck('id')->sort()->values()->all()
            === collect([$head->id, $inHeadedUnit->id, $inOwnUnit->id, $directReport->id])->sort()->values()->all())
    );

    expect($head->canAccessStaffMember($outside))->toBeFalse();
});

test('staff outside an administrator\'s units are reported as not found', function () {
    $head = User::factory()->restrictedAdmin([Permission::ReviewAttendance])->create(['department_id' => $this->finance->id]);
    $outside = User::factory()->create(['department_id' => $this->programmes->id]);

    $this->actingAs($head)->get(route('admin.timesheets.show', [$outside, '2026-11']))->assertNotFound();
});

test('administrators with the all units permission reach everyone', function () {
    $administrator = User::factory()->restrictedAdmin([Permission::ReviewAttendance, Permission::AccessAllUnits])->create(['department_id' => $this->finance->id]);
    $outside = User::factory()->create(['department_id' => $this->programmes->id]);

    $this->actingAs($administrator)->get(route('admin.timesheets.show', [$outside, '2026-11']))->assertOk();
});

test('a unit head can only add staff to their own units', function () {
    $head = User::factory()->restrictedAdmin([Permission::ManageStaff])->create(['department_id' => $this->finance->id]);

    $this->actingAs($head)->post(route('admin.staff.store'), [
        'name' => 'Ada Okon',
        'email' => 'ada@example.com',
        'role' => 'staff',
        'department_id' => $this->programmes->id,
    ])->assertSessionHasErrors(['department_id' => 'You can only place staff in the units you belong to or head.']);
});

test('only administrators who manage permissions can add another administrator', function () {
    $administrator = User::factory()->restrictedAdmin([Permission::ManageStaff, Permission::AccessAllUnits])->create();

    $this->actingAs($administrator)->post(route('admin.staff.store'), [
        'name' => 'Ada Okon',
        'email' => 'ada@example.com',
        'role' => 'chief_admin',
    ])->assertSessionHasErrors(['role' => 'You cannot give a new account this level of access.']);
});

test('editors without the publish permission save drafts and cannot change live content', function () {
    $editor = User::factory()->restrictedAdmin([Permission::EditWebsite])->create();

    $this->actingAs($editor)->post(route('admin.news.store'), [
        'title' => 'Community health day',
        'type' => 'news',
        'body' => 'We held a community health day.',
        'is_published' => true,
    ])->assertSessionHasNoErrors();

    expect(Post::query()->where('title', 'Community health day')->sole()->published_at)->toBeNull();

    $live = Post::factory()->create(['published_at' => now()->subDay()]);

    $this->actingAs($editor)->delete(route('admin.news.destroy', $live))->assertForbidden();
    expect($live->fresh())->not->toBeNull();
});

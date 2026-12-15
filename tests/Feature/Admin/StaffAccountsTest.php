<?php

use App\Enums\EmploymentType;
use App\Enums\Permission;
use App\Enums\StaffCategory;
use App\Enums\UserRole;
use App\Mail\StaffInvitation;
use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Zara Admin']);
});

test('staff cannot see staff accounts', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.staff.index'))->assertForbidden();
});

test('admins see every account, admins first', function () {
    $staffMember = User::factory()->create(['name' => 'Ada Okon']);

    $this->actingAs($this->admin)->get(route('admin.staff.index'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/staff/Index')
        ->where('staff.0.id', $this->admin->id)
        ->where('staff.0.is_current_user', true)
        ->where('staff.1.id', $staffMember->id)
        ->where('staff.1.role', 'staff')
    );
});

test('an admin adds a staff member, who sets their own password from the emailed link and signs in', function () {
    Mail::fake();

    $this->actingAs($this->admin)->post(route('admin.staff.store'), [
        'name' => 'Ada Okon',
        'email' => 'Ada@Example.com',
        'role' => 'staff',
        'staff_category' => 'technical',
    ])->assertSessionHasNoErrors()->assertRedirect(route('admin.staff.index'));

    $staffMember = User::query()->where('email', 'ada@example.com')->sole();
    expect($staffMember->name)->toBe('Ada Okon')
        ->and($staffMember->role)->toBe(UserRole::Staff)
        ->and($staffMember->staff_category)->toBe(StaffCategory::Technical)
        ->and($staffMember->hasVerifiedEmail())->toBeTrue();

    $setPasswordUrl = null;
    Mail::assertSent(StaffInvitation::class, function (StaffInvitation $mail) use (&$setPasswordUrl) {
        $setPasswordUrl = $mail->setPasswordUrl;

        return $mail->hasTo('ada@example.com');
    });

    auth()->logout();
    $token = basename(parse_url($setPasswordUrl, PHP_URL_PATH));
    $this->post(route('password.update'), [
        'token' => $token,
        'email' => 'ada@example.com',
        'password' => 'a-long-new-password',
        'password_confirmation' => 'a-long-new-password',
    ])->assertSessionHasNoErrors();

    expect(Hash::check('a-long-new-password', $staffMember->refresh()->password))->toBeTrue();
});

test('a staff member cannot be added twice with the same email address', function () {
    Mail::fake();
    User::factory()->create(['email' => 'ada@example.com']);

    $this->actingAs($this->admin)->post(route('admin.staff.store'), [
        'name' => 'Ada Okon',
        'email' => 'ada@example.com',
        'role' => 'staff',
    ])->assertSessionHasErrors(['email' => 'Someone already has an account with this email address.']);

    Mail::assertNothingSent();
});

test('a new account needs a name, email address and permissions', function () {
    $this->actingAs($this->admin)->post(route('admin.staff.store'), [])
        ->assertSessionHasErrors(['name', 'email', 'role', 'staff_category' => 'Choose the staff member\'s category.']);
});

test('a Chief Admin makes a staff member an administrator with the permissions they need', function () {
    $staffMember = User::factory()->create();

    $this->actingAs($this->admin)->put(route('admin.staff.access', $staffMember), [
        'role' => 'admin',
        'permissions' => ['payroll.run', 'requests.leave.approve'],
    ])->assertSessionHasNoErrors();

    $staffMember->refresh();
    expect($staffMember->role)->toBe(UserRole::Admin)
        ->and($staffMember->permissions)->toBe(['salaries.view', 'payroll.run', 'requests.leave.recommend', 'requests.leave.approve'])
        ->and($staffMember->hasPermission(Permission::ManageStaff))->toBeFalse();
});

test('administrators cannot change their own access', function () {
    $this->actingAs($this->admin)->put(route('admin.staff.access', $this->admin), ['role' => 'staff'])
        ->assertSessionHasErrors(['role' => 'You cannot change your own access. Ask a Chief Admin or the Owner.']);

    expect($this->admin->refresh()->role)->toBe(UserRole::ChiefAdmin);
});

test('a restricted administrator who manages permissions can only give permissions they have', function () {
    $manager = User::factory()->restrictedAdmin([Permission::ManagePermissions, Permission::ViewStaff, Permission::AccessAllUnits])->create();
    $staffMember = User::factory()->create();

    $this->actingAs($manager)->put(route('admin.staff.access', $staffMember), ['role' => 'admin', 'permissions' => ['salaries.view']])
        ->assertSessionHasErrors(['permissions' => 'You can only give permissions that you have yourself.']);

    $this->actingAs($manager)->put(route('admin.staff.access', $staffMember), ['role' => 'chief_admin'])
        ->assertSessionHasErrors(['role' => 'Only a Chief Admin or the Owner can give full access.']);

    $this->actingAs($manager)->put(route('admin.staff.access', $this->admin), ['role' => 'staff'])
        ->assertSessionHasErrors(['role' => 'Only a Chief Admin or the Owner can change a Chief Admin\'s account.']);

    expect($staffMember->refresh()->role)->toBe(UserRole::Staff)
        ->and($this->admin->refresh()->role)->toBe(UserRole::ChiefAdmin);
});

test('staff cannot give themselves administrative access', function () {
    $staffMember = User::factory()->create();

    $this->actingAs($staffMember)->put(route('admin.staff.access', $staffMember), ['role' => 'chief_admin'])
        ->assertForbidden();

    expect($staffMember->refresh()->role)->toBe(UserRole::Staff);
});

test('an administrator records a staff member\'s staff ID, unit, managers and employment details', function () {
    $department = Department::factory()->create(['name' => 'Programmes']);
    $manager = User::factory()->create();
    $supervisor = User::factory()->create();
    $reviewer = User::factory()->create();
    $staffMember = User::factory()->create(['email' => 'ada@example.com']);

    $this->actingAs($this->admin)->patch(route('admin.staff.update', $staffMember), [
        'name' => 'Ada Okon',
        'email' => 'ada@example.com',
        'staff_number' => 'CHICD/024',
        'department_id' => $department->id,
        'line_manager_id' => $manager->id,
        'supervisor_id' => $supervisor->id,
        'timesheet_reviewer_id' => $reviewer->id,
        'job_title' => 'Programme Officer',
        'employment_type' => 'full_time',
        'staff_category' => 'volunteers',
        'employment_started_on' => '2026-03-02',
    ])->assertSessionHasNoErrors();

    $staffMember->refresh();
    expect($staffMember->staff_number)->toBe('CHICD/024')
        ->and($staffMember->department_id)->toBe($department->id)
        ->and($staffMember->line_manager_id)->toBe($manager->id)
        ->and($staffMember->supervisor_id)->toBe($supervisor->id)
        ->and($staffMember->timesheet_reviewer_id)->toBe($reviewer->id)
        ->and($staffMember->employment_type)->toBe(EmploymentType::FullTime)
        ->and($staffMember->staff_category)->toBe(StaffCategory::Volunteers)
        ->and($staffMember->employment_started_on->toDateString())->toBe('2026-03-02');
});

test('two staff members cannot share a staff ID, and no one manages themselves', function () {
    User::factory()->create(['staff_number' => 'CHICD/001']);
    $staffMember = User::factory()->create();

    $this->actingAs($this->admin)->patch(route('admin.staff.update', $staffMember), [
        'name' => $staffMember->name,
        'email' => $staffMember->email,
        'staff_number' => 'CHICD/001',
        'line_manager_id' => $staffMember->id,
        'timesheet_reviewer_id' => $staffMember->id,
    ])->assertSessionHasErrors([
        'staff_number' => 'Another staff member already has this staff ID.',
        'line_manager_id' => 'A staff member cannot be their own line manager.',
        'timesheet_reviewer_id' => 'A staff member cannot review their own timesheets.',
    ]);
});

test('salaries are left out for administrators who may not see them', function () {
    $viewer = User::factory()->restrictedAdmin([Permission::ViewStaff, Permission::AccessAllUnits])->create();
    User::factory()->create(['monthly_salary' => 25_000_000]);

    $this->actingAs($viewer)->get(route('admin.staff.index'))->assertInertia(fn (Assert $page) => $page
        ->missing('staff.0.monthly_salary')
    );
});

test('an admin emails a staff member a new password link', function () {
    Mail::fake();
    $staffMember = User::factory()->create(['email' => 'ada@example.com']);

    $this->actingAs($this->admin)->post(route('admin.staff.password-link', $staffMember))->assertRedirect();

    Mail::assertSent(StaffInvitation::class, fn (StaffInvitation $mail) => $mail->hasTo('ada@example.com'));
});

test('the staff page counts active staff in each category, including volunteers', function () {
    User::factory()->count(3)->create(['staff_category' => StaffCategory::Volunteers]);
    User::factory()->create(['staff_category' => StaffCategory::Volunteers, 'deactivated_at' => now()]);
    User::factory()->create(['staff_category' => StaffCategory::Technical]);

    $this->actingAs($this->admin)->get(route('admin.staff.index'))->assertInertia(fn (Assert $page) => $page
        ->where('categoryCounts.0', ['value' => 'management', 'label' => 'Management', 'count' => 0])
        ->where('categoryCounts.1', ['value' => 'technical', 'label' => 'Technical', 'count' => 1])
        ->where('categoryCounts.4', ['value' => 'volunteers', 'label' => 'Volunteers', 'count' => 3])
        ->where('categoryCounts.5', ['value' => null, 'label' => 'No category yet', 'count' => 1])
    );
});

test('staff see their category on their Today page', function () {
    $staffMember = User::factory()->create(['staff_category' => StaffCategory::SupportStaff]);

    $this->actingAs($staffMember)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('staffCategory', 'Support Staff')
    );
});

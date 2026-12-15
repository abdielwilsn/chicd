<?php

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->owner()->create(['name' => 'Olu Owner', 'email' => 'owner@chicd.org']);
    $this->chiefAdmin = User::factory()->admin()->create(['name' => 'Chi Chief']);
});

test('the Owner and Chief Admins both have full administrative access', function () {
    foreach (Permission::cases() as $permission) {
        expect(Gate::forUser($this->owner)->allows($permission->value))->toBeTrue()
            ->and(Gate::forUser($this->chiefAdmin)->allows($permission->value))->toBeTrue();
    }
});

test('a Chief Admin cannot deactivate the Owner', function () {
    $this->actingAs($this->chiefAdmin)->post(route('admin.staff.deactivate', $this->owner))
        ->assertSessionHasErrors(['account' => 'The Owner account is protected. Only an Owner can change, disable or demote it.']);

    expect($this->owner->refresh()->isActive())->toBeTrue();
});

test('a Chief Admin cannot demote the Owner or make anyone an Owner', function () {
    $this->actingAs($this->chiefAdmin)->put(route('admin.staff.access', $this->owner), ['role' => 'staff'])
        ->assertSessionHasErrors(['role' => 'The Owner account is protected. Only an Owner can change, disable or demote it.']);

    $staffMember = User::factory()->create();
    $this->actingAs($this->chiefAdmin)->put(route('admin.staff.access', $staffMember), ['role' => 'owner'])
        ->assertSessionHasErrors(['role' => 'Only an Owner can make someone an Owner.']);

    expect($this->owner->refresh()->role)->toBe(UserRole::Owner)
        ->and($staffMember->refresh()->role)->toBe(UserRole::Staff);
});

test('a Chief Admin cannot change the Owner\'s sign-in details, send them a password link or reactivate them', function () {
    Mail::fake();

    $this->actingAs($this->chiefAdmin)->patch(route('admin.staff.update', $this->owner), [
        'name' => 'Olu Owner',
        'email' => 'takeover@example.com',
        'staff_category' => 'management',
    ])->assertForbidden();

    $this->actingAs($this->chiefAdmin)->post(route('admin.staff.password-link', $this->owner))->assertForbidden();

    $this->owner->forceFill(['deactivated_at' => now()])->save();
    $this->actingAs($this->chiefAdmin)->delete(route('admin.staff.reactivate', $this->owner))->assertForbidden();

    expect($this->owner->refresh()->email)->toBe('owner@chicd.org')
        ->and($this->owner->isActive())->toBeFalse();
    Mail::assertNothingSent();
});

test('a Chief Admin adds and removes other Chief Admins', function () {
    Mail::fake();

    $this->actingAs($this->chiefAdmin)->post(route('admin.staff.store'), [
        'name' => 'Ada Okon',
        'email' => 'ada@example.com',
        'role' => 'chief_admin',
        'staff_category' => 'management',
    ])->assertSessionHasNoErrors();

    $newChief = User::query()->where('email', 'ada@example.com')->sole();
    expect($newChief->role)->toBe(UserRole::ChiefAdmin);

    $this->actingAs($this->chiefAdmin)->put(route('admin.staff.access', $newChief), ['role' => 'staff'])->assertSessionHasNoErrors();
    expect($newChief->refresh()->role)->toBe(UserRole::Staff);

    $otherChief = User::factory()->admin()->create();
    $this->actingAs($this->chiefAdmin)->post(route('admin.staff.deactivate', $otherChief))->assertSessionHasNoErrors();
    expect($otherChief->refresh()->isActive())->toBeFalse();
});

test('a Chief Admin cannot add an Owner', function () {
    $this->actingAs($this->chiefAdmin)->post(route('admin.staff.store'), [
        'name' => 'Ada Okon',
        'email' => 'ada@example.com',
        'role' => 'owner',
        'staff_category' => 'management',
    ])->assertSessionHasErrors(['role' => 'You cannot give a new account this level of access.']);
});

test('the Owner adds and removes administrators at every level, including Chief Admins and other Owners', function () {
    $this->actingAs($this->owner)->put(route('admin.staff.access', $this->chiefAdmin), ['role' => 'staff'])->assertSessionHasNoErrors();
    expect($this->chiefAdmin->refresh()->role)->toBe(UserRole::Staff);

    $secondOwner = User::factory()->owner()->create();
    $this->actingAs($this->owner)->post(route('admin.staff.deactivate', $secondOwner))->assertSessionHasNoErrors();
    expect($secondOwner->refresh()->isActive())->toBeFalse();

    $staffMember = User::factory()->create();
    $this->actingAs($this->owner)->put(route('admin.staff.access', $staffMember), ['role' => 'owner'])->assertSessionHasNoErrors();
    expect($staffMember->refresh()->role)->toBe(UserRole::Owner);
});

test('an administrator who manages staff cannot deactivate or edit a Chief Admin', function () {
    $administrator = User::factory()->restrictedAdmin([Permission::ManageStaff, Permission::AccessAllUnits, Permission::ManagePermissions])->create();

    $this->actingAs($administrator)->post(route('admin.staff.deactivate', $this->chiefAdmin))
        ->assertSessionHasErrors(['account' => 'Only a Chief Admin or the Owner can change a Chief Admin\'s account.']);

    $this->actingAs($administrator)->patch(route('admin.staff.update', $this->chiefAdmin), [
        'name' => 'Chi Chief',
        'email' => 'takeover@example.com',
        'staff_category' => 'management',
    ])->assertForbidden();

    expect($this->chiefAdmin->refresh()->isActive())->toBeTrue();
});

test('the staff list marks the accounts the signed-in administrator cannot change', function () {
    $this->actingAs($this->chiefAdmin)->get(route('admin.staff.index'))->assertInertia(fn (Assert $page) => $page
        ->where('staff.0.id', $this->owner->id)
        ->where('staff.0.is_protected', true)
        ->where('staff.1.id', $this->chiefAdmin->id)
        ->where('staff.1.is_protected', false)
        ->where('assignableRoles', ['staff', 'admin', 'chief_admin'])
    );

    $this->actingAs($this->owner)->get(route('admin.staff.index'))->assertInertia(fn (Assert $page) => $page
        ->where('staff.0.is_protected', false)
        ->where('assignableRoles', ['staff', 'admin', 'chief_admin', 'owner'])
    );
});

test('the only Owner cannot delete their own account', function () {
    $this->actingAs($this->owner)->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors(['password' => 'You are the only Owner, so your account cannot be deleted. Make someone else an Owner first.']);

    expect($this->owner->fresh())->not->toBeNull();
});

test('an existing account is made the Owner from the command line', function () {
    $this->artisan('staff:make-owner', ['email' => $this->chiefAdmin->email])
        ->expectsOutputToContain('Chi Chief is now the Owner.')
        ->assertSuccessful();

    expect($this->chiefAdmin->refresh()->role)->toBe(UserRole::Owner);

    $this->artisan('staff:make-owner', ['email' => 'nobody@example.com'])->assertFailed();
});

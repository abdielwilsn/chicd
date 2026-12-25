<?php

use App\Enums\Permission;
use App\Models\OfficeAttendance;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->leaver = User::factory()->create(['deactivated_at' => now()]);
});

test('an administrator deletes a former account with its records, using their password', function () {
    OfficeAttendance::factory()->for($this->leaver)->create();

    $this->actingAs($this->admin)->delete(route('admin.staff.destroy', $this->leaver), ['password' => 'wrong'])->assertSessionHasErrors('password');
    expect($this->leaver->fresh())->not->toBeNull();

    $this->delete(route('admin.staff.destroy', $this->leaver), ['password' => 'password'])->assertSessionHasNoErrors()->assertRedirect();
    expect($this->leaver->fresh())->toBeNull();
    $this->assertDatabaseEmpty('office_attendances');
});

test('an account still in use must be deactivated first', function () {
    $colleague = User::factory()->create();

    $this->actingAs($this->admin)->delete(route('admin.staff.destroy', $colleague), ['password' => 'password'])->assertConflict();
    $this->actingAs($this->admin)->delete(route('admin.staff.destroy', $this->admin), ['password' => 'password'])->assertConflict();

    expect($colleague->fresh())->not->toBeNull()->and($this->admin->fresh())->not->toBeNull();
});

test('staff and administrators who do not manage staff cannot delete accounts', function () {
    $viewer = User::factory()->restrictedAdmin([Permission::ViewStaff, Permission::AccessAllUnits])->create();

    foreach ([User::factory()->create(), $viewer] as $user) {
        $this->actingAs($user)->delete(route('admin.staff.destroy', $this->leaver), ['password' => 'password'])->assertForbidden();
    }

    expect($this->leaver->fresh())->not->toBeNull();
});

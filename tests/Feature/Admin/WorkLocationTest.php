<?php

use App\Enums\Permission;
use App\Models\Office;
use App\Models\OfficeAttendance;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->restrictedAdmin([Permission::ManageWorkLocations])->create();
});

test('an administrator approves a field site for selected staff with its geofence', function () {
    $staffMember = User::factory()->create();

    $this->actingAs($this->admin)->post(route('admin.work-locations.store'), [
        'name' => 'Ikot Ekpene school',
        'address' => 'Ikot Ekpene, Akwa Ibom',
        'latitude' => 5.1794,
        'longitude' => 7.7149,
        'geofence_radius_metres' => 150,
        'is_for_everyone' => false,
        'staff_ids' => [$staffMember->id],
    ])->assertSessionHasNoErrors();

    $location = Office::query()->where('name', 'Ikot Ekpene school')->sole();
    expect($location->geofence_radius_metres)->toBe(150)
        ->and($location->is_for_everyone)->toBeFalse()
        ->and($location->assignedStaff->pluck('id')->all())->toBe([$staffMember->id]);
});

test('a location for everyone keeps no assigned staff', function () {
    $location = Office::factory()->create(['is_for_everyone' => false]);
    $location->assignedStaff()->attach(User::factory()->create());

    $this->actingAs($this->admin)->put(route('admin.work-locations.update', $location), [
        'name' => 'Uyo office',
        'latitude' => 5.0377,
        'longitude' => 7.9128,
        'geofence_radius_metres' => 100,
        'is_for_everyone' => true,
        'staff_ids' => [User::factory()->create()->id],
    ])->assertSessionHasNoErrors();

    expect($location->refresh()->is_for_everyone)->toBeTrue()
        ->and($location->assignedStaff()->count())->toBe(0);
});

test('a geofence smaller than phone location accuracy is refused', function () {
    $this->actingAs($this->admin)->post(route('admin.work-locations.store'), [
        'name' => 'Uyo office',
        'latitude' => 5.0377,
        'longitude' => 7.9128,
        'geofence_radius_metres' => 5,
        'is_for_everyone' => true,
    ])->assertSessionHasErrors(['geofence_radius_metres' => 'Use a radius of at least 20 metres: phone locations are rarely more precise than that.']);
});

test('a location staff have clocked in at is kept with their records', function () {
    $location = Office::factory()->create();
    OfficeAttendance::factory()->create(['office_id' => $location->id]);

    $this->actingAs($this->admin)->delete(route('admin.work-locations.destroy', $location))->assertConflict();

    expect($location->fresh())->not->toBeNull();
});

test('the attendance settings page is refused to administrators who manage neither locations nor working hours', function () {
    $this->actingAs(User::factory()->restrictedAdmin([Permission::ViewStaff])->create())
        ->get(route('admin.attendance-settings.index'))
        ->assertForbidden();
});

test('administrators who manage working hours but not locations see the holidays only', function () {
    Office::factory()->create();

    $this->actingAs(User::factory()->restrictedAdmin([Permission::ManageWorkingHours])->create())
        ->get(route('admin.attendance-settings.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/attendance-settings/Index')
            ->where('locations', [])
        );
});

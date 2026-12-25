<?php

use App\Actions\Timesheets\BuildMonthlyTimesheet;
use App\Actions\Timesheets\SummariseAttendance;
use App\Enums\Permission;
use App\Models\OfficeAttendance;
use App\Models\SiteSetting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['chicd.working_hours' => ['days' => [1, 2, 3, 4, 5], 'start' => '08:00', 'end' => '17:00', 'grace_minutes' => 15]]);
    $this->travelTo('2026-12-16 10:00:00');
    $this->admin = User::factory()->restrictedAdmin([Permission::ManageWorkingHours])->create();
    $this->hours = ['from' => '2026-12-14', 'days' => [4, 1, 2, 3], 'start' => '09:00', 'end' => '16:00', 'grace_minutes' => 0];
});

/**
 * @return array<string, mixed>
 */
function summariseMonth(User $user, int $month): array
{
    $start = CarbonImmutable::create(2026, $month, 1, 0, 0, 0, 'Africa/Lagos');

    return app(SummariseAttendance::class)->handle($user, $start, app(BuildMonthlyTimesheet::class)->handle($user, $start));
}

test('new standard hours apply from their day, and earlier days keep theirs', function () {
    $staff = User::factory()->create(['created_at' => '2026-10-01 09:00:00']);

    // 08:30 in Lagos: late under the old hours, early under the new ones.
    foreach (['2026-11-02', '2026-12-10', '2026-12-14'] as $day) {
        OfficeAttendance::factory()->for($staff)->clockedOut()->create(['clocked_in_at' => "{$day} 07:30:00", 'clocked_out_at' => "{$day} 15:00:00"]);
    }

    $november = summariseMonth($staff, 11);

    $this->actingAs($this->admin)->post(route('admin.organisation-hours.store'), $this->hours)->assertSessionHasNoErrors();

    $december = summariseMonth($staff->fresh(), 12);

    expect(summariseMonth($staff->fresh(), 11))->toEqual($november)
        ->and(array_column($december['lateDays'], 'date'))->toBe(['2026-12-10'])
        ->and(SiteSetting::workingHoursOn('2026-12-13')['start'])->toBe('08:00')
        ->and(SiteSetting::workingHoursOn('2026-12-14'))->toBe(['days' => [1, 2, 3, 4], 'start' => '09:00', 'end' => '16:00', 'grace_minutes' => 0])
        ->and(User::organisationSchedule()[5])->toBeNull();
});

test('completed months cannot be changed', function () {
    $this->actingAs($this->admin)->post(route('admin.organisation-hours.store'), [...$this->hours, 'from' => '2026-11-30'])
        ->assertSessionHasErrors('from');

    SiteSetting::storeWorkingHours([[...$this->hours, 'from' => '2026-11-10']]);

    $this->actingAs($this->admin)->delete(route('admin.organisation-hours.destroy', '2026-11-10'))->assertConflict();

    expect(SiteSetting::savedWorkingHours())->toHaveCount(1);
});

test('a change can be replaced and removed while its month is open', function () {
    $this->actingAs($this->admin)->post(route('admin.organisation-hours.store'), $this->hours);
    $this->post(route('admin.organisation-hours.store'), [...$this->hours, 'start' => '10:00']);

    expect(SiteSetting::savedWorkingHours())->toHaveCount(1)
        ->and(SiteSetting::workingHoursOn('2026-12-14')['start'])->toBe('10:00');

    $this->delete(route('admin.organisation-hours.destroy', '2026-12-14'))->assertRedirect();

    expect(SiteSetting::workingHoursOn('2026-12-14')['start'])->toBe('08:00');
});

test('the hours need a working day and a closing time after the start', function () {
    $this->actingAs($this->admin)->post(route('admin.organisation-hours.store'), [...$this->hours, 'days' => [], 'end' => '08:00'])
        ->assertSessionHasErrors(['days', 'end']);
});

test('staff choose from the saved field activity programmes', function () {
    $this->actingAs($this->admin)->put(route('admin.field-programmes.update'), ['programmes' => ['Clean Water', 'Outreach']])
        ->assertSessionHasNoErrors();

    expect(SiteSetting::fieldProgrammes())->toBe(['Clean Water', 'Outreach']);

    $this->put(route('admin.field-programmes.update'), ['programmes' => ['Outreach', 'outreach']])->assertSessionHasErrors();
    $this->get(route('admin.attendance-settings.index'))->assertInertia(fn (Assert $page) => $page
        ->where('fieldProgrammes', ['Clean Water', 'Outreach'])
        ->where('organisationHours.earliest', '2026-12-01')
    );
});

test('only administrators who manage working hours may change these', function () {
    $other = User::factory()->restrictedAdmin([Permission::PublishWebsite])->create();

    $this->actingAs($other)->post(route('admin.organisation-hours.store'), $this->hours)->assertForbidden();
    $this->actingAs($other)->put(route('admin.field-programmes.update'), ['programmes' => ['Outreach']])->assertForbidden();
});

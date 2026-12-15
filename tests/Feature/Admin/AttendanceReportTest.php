<?php

use App\Enums\Permission;
use App\Models\Department;
use App\Models\FieldActivity;
use App\Models\OfficeAttendance;
use App\Models\PublicHoliday;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00:00', 'Africa/Lagos'));
    $this->admin = User::factory()->restrictedAdmin([Permission::ReviewAttendance, Permission::AccessAllUnits, Permission::DownloadReports])->create();
    $this->member = User::factory()->create(['name' => 'Ada Okon', 'created_at' => '2026-01-01 00:00:00']);

    // Monday 23 November to Friday 4 December 2026: ten working days.
    OfficeAttendance::factory()->for($this->member)->clockedOut()->create([
        'clocked_in_at' => CarbonImmutable::parse('2026-11-23 08:00', 'Africa/Lagos')->utc(),
        'clocked_out_at' => CarbonImmutable::parse('2026-11-23 16:00', 'Africa/Lagos')->utc(),
    ]);
    OfficeAttendance::factory()->for($this->member)->clockedOut()->create([
        'clocked_in_at' => CarbonImmutable::parse('2026-12-01 09:30', 'Africa/Lagos')->utc(),
        'clocked_out_at' => CarbonImmutable::parse('2026-12-01 16:00', 'Africa/Lagos')->utc(),
    ]);
    FieldActivity::factory()->for($this->member)->ended()->create([
        'started_at' => CarbonImmutable::parse('2026-12-02 08:00', 'Africa/Lagos')->utc(),
        'ended_at' => CarbonImmutable::parse('2026-12-02 10:00', 'Africa/Lagos')->utc(),
    ]);
    OfficeAttendance::factory()->for($this->member)->clockedOut()->create([
        'clocked_in_at' => CarbonImmutable::parse('2026-12-08 08:00', 'Africa/Lagos')->utc(),
        'clocked_out_at' => CarbonImmutable::parse('2026-12-08 16:00', 'Africa/Lagos')->utc(),
    ]);
    PublicHoliday::factory()->create(['date' => '2026-11-24', 'name' => 'Test holiday']);
});

test('an administrator sees any staff member\'s records and summary for a custom period across months', function () {
    $this->actingAs($this->admin)->get(route('admin.attendance-reports.index', ['staff' => $this->member->id, 'from' => '2026-11-23', 'to' => '2026-12-04']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/attendance-reports/Index')
            ->where('filters', ['staff' => $this->member->id, 'from' => '2026-11-23', 'to' => '2026-12-04'])
            ->where('report.staff.name', 'Ada Okon')
            ->where('report.periodLabel', '23 November 2026 to 4 December 2026')
            ->has('report.days', 3)
            ->where('report.days.0.date', '2026-11-23')
            ->where('report.totals.daysWorked', 3)
            ->where('report.totals.officeMinutes', 870)
            ->where('report.totals.fieldMinutes', 120)
            ->where('report.attendance.workingDays', 9)
            ->has('report.attendance.lateDays', 1)
            ->has('report.attendance.absentDays', 6)
            ->has('report.attendance.holidays', 1)
            ->where('canDownload', true)
        );
});

test('without a staff member the page offers everyone within reach and covers the month so far', function () {
    $this->actingAs($this->admin)->get(route('admin.attendance-reports.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('report', null)
            ->where('filters.from', '2026-12-01')
            ->where('filters.to', '2026-12-10')
            ->where('staff', fn ($staff) => collect($staff)->pluck('name')->contains('Ada Okon'))
        );
});

test('the period must be in order and no longer than a year', function () {
    $this->actingAs($this->admin)->get(route('admin.attendance-reports.index', ['staff' => $this->member->id, 'from' => '2026-12-04', 'to' => '2026-11-23']))
        ->assertSessionHasErrors(['to' => 'The end date must be on or after the start date.']);

    $this->actingAs($this->admin)->get(route('admin.attendance-reports.index', ['staff' => $this->member->id, 'from' => '2025-01-01', 'to' => '2026-12-01']))
        ->assertSessionHasErrors(['to' => 'A report can cover at most a year. Choose a shorter period.']);
});

test('the report downloads as a PDF or a CSV for the chosen period', function () {
    $csv = $this->actingAs($this->admin)->get(route('admin.attendance-reports.download', ['user' => $this->member, 'format' => 'csv', 'from' => '2026-11-23', 'to' => '2026-12-04']));
    $csv->assertOk()->assertDownload('chicd-attendance-ada-okon-2026-11-23-to-2026-12-04.csv');
    $content = $csv->streamedContent();
    expect($content)->toContain('Period,"23 November 2026 to 4 December 2026"')
        ->toContain('"Days worked",3')
        ->toContain('2026-12-01,Office')
        ->not->toContain('2026-12-08');

    $this->actingAs($this->admin)->get(route('admin.attendance-reports.download', ['user' => $this->member, 'format' => 'pdf', 'from' => '2026-11-23', 'to' => '2026-12-04']))
        ->assertOk()
        ->assertDownload('chicd-attendance-ada-okon-2026-11-23-to-2026-12-04.pdf');
});

test('downloading needs the download permission, and staff outside the administrator\'s units are not found', function () {
    $viewer = User::factory()->restrictedAdmin([Permission::ReviewAttendance, Permission::AccessAllUnits])->create();
    $this->actingAs($viewer)->get(route('admin.attendance-reports.download', ['user' => $this->member, 'format' => 'csv']))->assertForbidden();

    $unit = Department::factory()->create();
    $unitAdmin = User::factory()->restrictedAdmin([Permission::ReviewAttendance, Permission::DownloadReports])->create(['department_id' => $unit->id]);
    $this->actingAs($unitAdmin)->get(route('admin.attendance-reports.download', ['user' => $this->member, 'format' => 'csv']))->assertNotFound();
    $this->actingAs($unitAdmin)->get(route('admin.attendance-reports.index', ['staff' => $this->member->id]))
        ->assertInertia(fn (Assert $page) => $page->where('report', null));
});

test('staff cannot open attendance reports', function () {
    $this->actingAs($this->member)->get(route('admin.attendance-reports.index'))->assertForbidden();
});

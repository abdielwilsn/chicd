<?php

use App\Enums\Permission;
use App\Models\Department;
use App\Models\PayrollRecord;
use App\Models\User;
use App\Notifications\PayslipReady;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-10 10:00:00');
    $this->staff = User::factory()->create([
        'name' => 'Ada Okon',
        'staff_number' => 'CHICD/024',
        'job_title' => 'Programme Officer',
        'department_id' => Department::factory()->create(['name' => 'Programmes'])->id,
        'created_at' => '2026-10-01 09:00:00',
    ]);
});

test('a staff member lists their payslips once their pay is approved, newest first', function () {
    PayrollRecord::factory()->for($this->staff)->paid()->create(['month' => '2026-10-01']);
    PayrollRecord::factory()->for($this->staff)->approved()->create(['month' => '2026-11-01', 'attendance_adjustment' => -500000, 'adjustment_note' => '1 unexplained absence']);
    PayrollRecord::factory()->for($this->staff)->create(['month' => '2026-09-01']);
    PayrollRecord::factory()->paid()->create(['month' => '2026-11-01']);

    $this->actingAs($this->staff)->get(route('payslips.index'))->assertInertia(fn (Assert $page) => $page
        ->component('payslips/Index')
        ->has('payslips', 2)
        ->where('payslips.0.month', '2026-11')
        ->where('payslips.0.status', 'approved')
        ->where('payslips.0.netPay', '₦145,000.00')
        ->where('payslips.1.month', '2026-10')
        ->where('payslips.1.paidOn', '10 December 2026')
    );
});

test('a payslip shows the employee, the salary, the adjustment with its reason and the net pay', function () {
    PayrollRecord::factory()->for($this->staff)->paid()->create(['month' => '2026-11-01', 'attendance_adjustment' => -500000, 'adjustment_note' => '1 unexplained absence']);

    $this->actingAs($this->staff)->get(route('payslips.show', '2026-11'))->assertInertia(fn (Assert $page) => $page
        ->component('payslips/Show')
        ->where('payslip.monthLabel', 'November 2026')
        ->where('payslip.employee.staffNumber', 'CHICD/024')
        ->where('payslip.employee.department', 'Programmes')
        ->where('payslip.salary', '₦150,000.00')
        ->where('payslip.adjustment.label', 'Attendance deduction')
        ->where('payslip.adjustment.amount', '₦5,000.00')
        ->where('payslip.adjustment.note', '1 unexplained absence')
        ->where('payslip.netPay', '₦145,000.00')
        ->has('payslip.attendance.workingDays')
    );
});

test('a staff member downloads their payslip as a PDF', function () {
    PayrollRecord::factory()->for($this->staff)->paid()->create(['month' => '2026-11-01']);

    $this->actingAs($this->staff)->get(route('payslips.download', '2026-11'))
        ->assertOk()
        ->assertDownload('chicd-payslip-ada-okon-2026-11.pdf');
});

test('pending pay has no payslip yet, and nobody sees anyone else\'s', function () {
    PayrollRecord::factory()->for($this->staff)->create(['month' => '2026-11-01']);
    PayrollRecord::factory()->paid()->create(['month' => '2026-10-01']);

    $this->actingAs($this->staff)->get(route('payslips.show', '2026-11'))->assertNotFound();
    $this->actingAs($this->staff)->get(route('payslips.download', '2026-11'))->assertNotFound();
    $this->actingAs($this->staff)->get(route('payslips.show', '2026-10'))->assertNotFound();
});

test('payroll administrators download a staff member\'s payslip; others cannot', function () {
    PayrollRecord::factory()->for($this->staff)->approved()->create(['month' => '2026-11-01']);
    $payroll = User::factory()->restrictedAdmin([Permission::ViewSalaries, Permission::AccessAllUnits])->create();
    $other = User::factory()->restrictedAdmin([Permission::ReviewAttendance, Permission::AccessAllUnits])->create();
    $route = route('admin.payroll.payslip', ['user' => $this->staff, 'month' => '2026-11']);

    $this->actingAs($payroll)->get($route)->assertOk()->assertDownload('chicd-payslip-ada-okon-2026-11.pdf');
    $this->actingAs($other)->get($route)->assertForbidden();
});

test('the staff member is told when their pay is paid and their payslip is ready', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    PayrollRecord::factory()->for($this->staff)->approved()->create(['month' => '2026-11-01']);

    $this->actingAs($admin)->post(route('admin.payroll.pay', ['user' => $this->staff, 'month' => '2026-11']))->assertSessionHasNoErrors();

    Notification::assertSentTo($this->staff, PayslipReady::class, fn (PayslipReady $notification) => $notification->toArray($this->staff)['url'] === route('payslips.show', '2026-11'));
});

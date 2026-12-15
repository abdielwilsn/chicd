<?php

use App\Enums\DeductionMethod;
use App\Enums\Permission;
use App\Models\DeductionType;
use App\Models\PayrollRecord;
use App\Models\Timesheet;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-05 10:00:00');
    $this->admin = User::factory()->admin()->create(['name' => 'Zara Admin', 'created_at' => '2026-10-01 09:00:00']);
    $this->staff = User::factory()->create(['name' => 'Ada Okon', 'created_at' => '2026-10-01 09:00:00']);
    $this->types = DeductionType::query()->pluck('id', 'code');
});

/**
 * A full salary setup: ₦150,000 with PAYE ₦7,500, pension 8%, NHF 2.5% and
 * no health insurance.
 *
 * @return array<string, mixed>
 */
function salarySetup(array $types): array
{
    return [
        'monthly_salary' => '150000',
        'deductions' => [
            ['deduction_type_id' => $types['paye'], 'method' => 'fixed', 'value' => '7500'],
            ['deduction_type_id' => $types['pension'], 'method' => 'percentage', 'value' => '8'],
            ['deduction_type_id' => $types['nhf'], 'method' => 'percentage', 'value' => '2.5'],
            ['deduction_type_id' => $types['health_insurance'], 'method' => 'not_applicable', 'value' => null],
        ],
    ];
}

test('PAYE, pension, NHF and health insurance come with the system', function () {
    expect(DeductionType::query()->ordered()->pluck('name')->all())->toBe(['PAYE', 'Pension', 'NHF', 'Health insurance']);
});

test('a payroll administrator sets up an employee\'s salary and deductions, with fixed amounts encrypted', function () {
    $this->actingAs($this->admin)->put(route('admin.staff.salary', $this->staff), salarySetup($this->types->all()))
        ->assertSessionHasNoErrors();

    $setup = $this->staff->staffDeductions()->get()->keyBy('deduction_type_id');
    expect($this->staff->refresh()->monthly_salary)->toBe(15000000)
        ->and($setup[$this->types['paye']]->method)->toBe(DeductionMethod::Fixed)
        ->and($setup[$this->types['paye']]->amount)->toBe(750000)
        ->and($setup[$this->types['pension']]->rate)->toBe('8.000')
        ->and($setup[$this->types['health_insurance']]->method)->toBe(DeductionMethod::NotApplicable)
        ->and(DB::table('staff_deductions')->where('deduction_type_id', $this->types['paye'])->value('amount'))->not->toContain('750000');

    $this->actingAs($this->admin)->get(route('admin.staff.index'))->assertInertia(fn (Assert $page) => $page
        ->where('staff.1.name', 'Ada Okon')
        ->where('staff.1.deductions', fn ($deductions) => collect($deductions)->firstWhere('deduction_type_id', $this->types['nhf'])['value'] === '2.5')
        ->has('deductionTypes', 4)
    );
});

test('the payroll page works out each deduction and the net pay from the setup', function () {
    $this->actingAs($this->admin)->put(route('admin.staff.salary', $this->staff), salarySetup($this->types->all()));
    PayrollRecord::factory()->for($this->staff)->create(['month' => '2026-11-01', 'attendance_adjustment' => -500000, 'adjustment_note' => '1 unexplained absence']);

    $this->actingAs($this->admin)->get(route('admin.payroll.index', ['month' => '2026-11']))->assertInertia(fn (Assert $page) => $page
        ->where('staff.0.name', 'Ada Okon')
        ->where('staff.0.grossPay', '₦145,000.00')
        ->where('staff.0.deductions', [
            ['name' => 'PAYE', 'basis' => null, 'amount' => '₦7,500.00'],
            ['name' => 'Pension', 'basis' => '8% of salary', 'amount' => '₦12,000.00'],
            ['name' => 'NHF', 'basis' => '2.5% of salary', 'amount' => '₦3,750.00'],
        ])
        ->where('staff.0.totalDeductions', '₦23,250.00')
        ->where('staff.0.netPay', '₦121,750.00')
    );
});

test('pay cannot be approved until every statutory deduction is set up or marked Not applicable', function () {
    $this->staff->monthly_salary = 15000000;
    $this->staff->save();
    Timesheet::factory()->for($this->staff)->finalised()->create(['month' => '2026-11-01']);
    $this->staff->staffDeductions()->create(['deduction_type_id' => $this->types['paye'], 'method' => DeductionMethod::NotApplicable]);

    $this->actingAs($this->admin)->post(route('admin.payroll.approve', ['user' => $this->staff, 'month' => '2026-11']))
        ->assertSessionHasErrors(['payroll' => 'Pension, NHF, Health insurance are not set up. Set an amount or mark each Not applicable in the salary setup on the Staff accounts page.']);

    $this->assertDatabaseEmpty('payroll_records');
});

test('approved pay keeps the deductions it was approved with, and the payslip shows each one', function () {
    $this->actingAs($this->admin)->put(route('admin.staff.salary', $this->staff), salarySetup($this->types->all()));
    Timesheet::factory()->for($this->staff)->finalised()->create(['month' => '2026-11-01']);

    $this->actingAs($this->admin)->post(route('admin.payroll.approve', ['user' => $this->staff, 'month' => '2026-11']))->assertSessionHasNoErrors();

    // The employee's circumstances change after approval.
    $changed = salarySetup($this->types->all());
    $changed['deductions'][1]['value'] = '10';
    $this->actingAs($this->admin)->put(route('admin.staff.salary', $this->staff), $changed)->assertSessionHasNoErrors();

    $record = PayrollRecord::sole();
    expect($record->deductions)->toHaveCount(3)
        ->and($record->approvedBreakdown()['net'])->toBe(12675000)
        ->and(DB::table('payroll_records')->value('deductions'))->not->toContain('Pension');

    $this->actingAs($this->staff)->get(route('payslips.show', '2026-11'))->assertInertia(fn (Assert $page) => $page
        ->where('payslip.salary', '₦150,000.00')
        ->where('payslip.grossPay', '₦150,000.00')
        ->where('payslip.deductions.1', ['name' => 'Pension', 'basis' => '8% of salary', 'amount' => '₦12,000.00'])
        ->where('payslip.totalDeductions', '₦23,250.00')
        ->where('payslip.netPay', '₦126,750.00')
    );
    $this->actingAs($this->staff)->get(route('payslips.index'))->assertInertia(fn (Assert $page) => $page
        ->where('payslips.0.netPay', '₦126,750.00')
    );
    $this->actingAs($this->admin)->get(route('admin.payroll.payslip', ['user' => $this->staff, 'month' => '2026-11']))->assertOk()->assertDownload();
});

test('moving approved pay back to Pending picks up the current setup again', function () {
    $this->actingAs($this->admin)->put(route('admin.staff.salary', $this->staff), salarySetup($this->types->all()));
    Timesheet::factory()->for($this->staff)->finalised()->create(['month' => '2026-11-01']);
    $this->actingAs($this->admin)->post(route('admin.payroll.approve', ['user' => $this->staff, 'month' => '2026-11']));

    $this->actingAs($this->admin)->delete(route('admin.payroll.reopen', ['user' => $this->staff, 'month' => '2026-11']))->assertRedirect();

    expect(PayrollRecord::sole()->deductions)->toBeNull();
});

test('pay cannot be approved when the deductions are more than the pay', function () {
    $setup = salarySetup($this->types->all());
    $setup['deductions'][0]['value'] = '200000';
    $this->actingAs($this->admin)->put(route('admin.staff.salary', $this->staff), $setup);
    Timesheet::factory()->for($this->staff)->finalised()->create(['month' => '2026-11-01']);

    $this->actingAs($this->admin)->post(route('admin.payroll.approve', ['user' => $this->staff, 'month' => '2026-11']))
        ->assertSessionHasErrors(['payroll' => 'The deductions are more than the pay. Check the salary setup and the adjustment.']);
});

test('a rate must be a percentage and a fixed deduction needs an amount', function () {
    $setup = salarySetup($this->types->all());
    $setup['deductions'][1]['value'] = '120';
    $setup['deductions'][0]['value'] = '';

    $this->actingAs($this->admin)->put(route('admin.staff.salary', $this->staff), $setup)
        ->assertSessionHasErrors([
            'deductions.0.value' => 'Enter the monthly PAYE amount in naira.',
            'deductions.1.value' => 'Enter the Pension rate as a percentage from 0 to 100, with up to three decimal places.',
        ]);
});

test('payroll administrators add other deductions, set them up per employee and remove them; statutory ones stay', function () {
    $this->actingAs($this->admin)->post(route('admin.deduction-types.store'), ['name' => 'Staff loan repayment'])->assertSessionHasNoErrors();
    $loan = DeductionType::query()->where('name', 'Staff loan repayment')->sole();
    expect($loan->isStatutory())->toBeFalse();

    $setup = salarySetup($this->types->all());
    $setup['deductions'][] = ['deduction_type_id' => $loan->id, 'method' => 'fixed', 'value' => '10000'];
    $this->actingAs($this->admin)->put(route('admin.staff.salary', $this->staff), $setup)->assertSessionHasNoErrors();

    $this->actingAs($this->admin)->get(route('admin.payroll.index', ['month' => '2026-11']))->assertInertia(fn (Assert $page) => $page
        ->where('staff.0.deductions.3', ['name' => 'Staff loan repayment', 'basis' => null, 'amount' => '₦10,000.00'])
        ->where('staff.0.netPay', '₦116,750.00')
    );

    // Someone without it set up is not blocked by it.
    $other = User::factory()->create(['created_at' => '2026-10-01 09:00:00']);
    markDeductionsNotApplicable($other);
    $other->monthly_salary = 10000000;
    $other->save();
    Timesheet::factory()->for($other)->finalised()->create(['month' => '2026-11-01']);
    $this->actingAs($this->admin)->post(route('admin.payroll.approve', ['user' => $other, 'month' => '2026-11']))->assertSessionHasNoErrors();

    $this->actingAs($this->admin)->patch(route('admin.deduction-types.update', $loan), ['name' => 'Cooperative loan'])->assertSessionHasNoErrors();
    expect($loan->refresh()->name)->toBe('Cooperative loan');

    $this->actingAs($this->admin)->delete(route('admin.deduction-types.destroy', $loan))->assertSessionHasNoErrors();
    expect(DeductionType::query()->find($loan->id))->toBeNull()
        ->and($this->staff->staffDeductions()->count())->toBe(4);

    $this->actingAs($this->admin)->delete(route('admin.deduction-types.destroy', $this->types['paye']))
        ->assertSessionHasErrors(['deduction']);
    expect(DeductionType::query()->count())->toBe(4);
});

test('administrators who can only view salaries cannot change the setup or the deduction types', function () {
    $viewer = User::factory()->restrictedAdmin([Permission::ViewSalaries, Permission::ViewStaff, Permission::AccessAllUnits])->create();

    $this->actingAs($viewer)->put(route('admin.staff.salary', $this->staff), salarySetup($this->types->all()))->assertForbidden();
    $this->actingAs($viewer)->post(route('admin.deduction-types.store'), ['name' => 'Union dues'])->assertForbidden();

    $this->actingAs($viewer)->get(route('admin.staff.index'))->assertInertia(fn (Assert $page) => $page->has('deductionTypes', 4));
});

test('administrators who cannot see salaries see no deduction setup', function () {
    $manager = User::factory()->restrictedAdmin([Permission::ViewStaff, Permission::AccessAllUnits])->create();
    markDeductionsNotApplicable($this->staff);

    $this->actingAs($manager)->get(route('admin.staff.index'))->assertInertia(fn (Assert $page) => $page
        ->has('deductionTypes', 0)
        ->missing('staff.0.deductions')
        ->missing('staff.1.deductions')
    );
});

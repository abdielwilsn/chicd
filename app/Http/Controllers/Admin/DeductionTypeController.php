<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveDeductionTypeRequest;
use App\Models\DeductionType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * The kinds of deduction payroll administrators can set up for staff,
 * besides PAYE, pension, NHF and health insurance, which come with the
 * system and cannot be removed.
 */
class DeductionTypeController extends Controller
{
    /**
     * Add a kind of deduction. It is Not applicable for everyone until it is
     * set up for them.
     */
    public function store(SaveDeductionTypeRequest $request): RedirectResponse
    {
        DeductionType::create([
            'name' => $request->string('name')->squish()->toString(),
            'sort_order' => (int) DeductionType::query()->max('sort_order') + 1,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Deduction added. Set it up for the staff it applies to on the Staff accounts page.')]);

        return back();
    }

    /**
     * Rename a kind of deduction. Payslips already approved keep the old
     * name.
     */
    public function update(SaveDeductionTypeRequest $request, DeductionType $deductionType): RedirectResponse
    {
        $deductionType->update(['name' => $request->string('name')->squish()->toString()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Deduction renamed.')]);

        return back();
    }

    /**
     * Remove a kind of deduction added by an administrator, with everyone's
     * setup for it. Payslips already approved keep it.
     */
    public function destroy(DeductionType $deductionType): RedirectResponse
    {
        if ($deductionType->isStatutory()) {
            throw ValidationException::withMessages(['deduction' => 'PAYE, pension, NHF and health insurance cannot be removed. Mark them Not applicable for staff they do not apply to.']);
        }

        $deductionType->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Deduction removed. Payslips already approved still show it.')]);

        return back();
    }
}

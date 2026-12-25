<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOrganisationHoursRequest;
use App\Http\Requests\Admin\UpdateFieldProgrammesRequest;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * The organisation's standard working hours, and the programmes staff record
 * field activities against.
 */
class OrganisationHoursController extends Controller
{
    /**
     * Set the standard hours from a day onwards. Earlier days keep the hours
     * that applied then, so past attendance and payslips do not change.
     */
    public function store(StoreOrganisationHoursRequest $request): RedirectResponse
    {
        $hours = $request->hours();

        SiteSetting::storeWorkingHours([
            ...array_filter(SiteSetting::savedWorkingHours(), fn (array $saved): bool => $saved['from'] !== $hours['from']),
            $hours,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Standard working hours saved.')]);

        return back();
    }

    /**
     * Remove a change that has not affected a completed month, so the hours
     * before it carry on.
     */
    public function destroy(string $from): RedirectResponse
    {
        abort_if($from < SiteSetting::earliestHoursChange(), 409, 'These hours already apply to a completed month, so they are kept.');

        SiteSetting::storeWorkingHours(array_filter(SiteSetting::savedWorkingHours(), fn (array $saved): bool => $saved['from'] !== $from));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The change was removed.')]);

        return back();
    }

    /**
     * Save the programmes staff choose from. Activities already recorded
     * keep the name they were recorded with.
     */
    public function updateFieldProgrammes(UpdateFieldProgrammesRequest $request): RedirectResponse
    {
        SiteSetting::store([SiteSetting::FieldProgrammes => $request->validated('programmes')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Field activity programmes saved.')]);

        return back();
    }
}

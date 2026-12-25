<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateDonationSettingsRequest;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class DonationSettingsController extends Controller
{
    /**
     * Save the amounts the Donate page suggests.
     */
    public function update(UpdateDonationSettingsRequest $request): RedirectResponse
    {
        SiteSetting::store([SiteSetting::SuggestedDonations => $request->suggestedAmounts()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Suggested amounts saved. The Donate page shows them now.')]);

        return back();
    }
}

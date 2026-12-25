<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateWebsiteSettingsRequest;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class WebsiteSettingsController extends Controller
{
    /**
     * The public contact details shown in the footer and on the Contact page,
     * and the office entrance's map pin.
     */
    public function edit(): Response
    {
        $pin = SiteSetting::mapPin();

        return Inertia::render('admin/website-settings/Edit', [
            'contact' => SiteSetting::contact(),
            'social' => SiteSetting::socialLinks(),
            'mapPin' => $pin ? "{$pin['latitude']}, {$pin['longitude']}" : '',
        ]);
    }

    /**
     * Save the public contact details and map pin.
     */
    public function update(UpdateWebsiteSettingsRequest $request): RedirectResponse
    {
        SiteSetting::store($request->contactSettings());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Contact details saved. The website shows them now.')]);

        return back();
    }
}

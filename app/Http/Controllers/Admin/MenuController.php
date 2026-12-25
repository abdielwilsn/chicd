<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMenusRequest;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The website's main menu and footer links. The built-in links are listed in
 * resources/js/lib/siteContent.ts; what is saved here is how administrators
 * renamed, ordered and hid them, and the links they added.
 */
class MenuController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('admin/menus/Edit');
    }

    /**
     * Save the menus, which the website shows straight away.
     */
    public function update(UpdateMenusRequest $request): RedirectResponse
    {
        SiteSetting::store([SiteSetting::Menus => $request->validated()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Menus saved. The website shows them now.')]);

        return back();
    }

    /**
     * Return to the original menus.
     */
    public function destroy(): RedirectResponse
    {
        SiteSetting::store([SiteSetting::Menus => null]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The original menus are back on the website.')]);

        return to_route('admin.menus.edit');
    }
}

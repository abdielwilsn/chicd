<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\StoresPublicUploads;
use App\Enums\ThematicArea;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateThematicAreaPhotoRequest;
use App\Models\MediaItem;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class HomepagePhotoController extends Controller
{
    use StoresPublicUploads;

    /**
     * The thematic area photographs that take turns in the home page hero,
     * and how many gallery items are chosen to show there instead.
     */
    public function edit(): Response
    {
        return Inertia::render('admin/homepage-photos/Edit', [
            'heroMediaCount' => MediaItem::query()->published()->where('show_in_hero', true)->count(),
        ]);
    }

    /**
     * Replace a thematic area's photograph. It shows on the website at once,
     * so only administrators who can publish may do it.
     */
    public function update(UpdateThematicAreaPhotoRequest $request, ThematicArea $area): RedirectResponse
    {
        $images = SiteSetting::storedThematicAreaImages();
        $replaced = $images[$area->value]['path'] ?? null;

        $images[$area->value] = [
            'path' => $this->storeUpload($request->file('photo'), 'thematic-areas'),
            'alt' => $request->string('alt')->squish()->toString(),
        ];

        SiteSetting::store([SiteSetting::ThematicAreaImages => $images]);

        if ($replaced) {
            Storage::disk('public')->delete($replaced);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The :area photograph was replaced. The website shows it now.', ['area' => $area->label()])]);

        return back();
    }

    /**
     * Go back to a thematic area's original photograph.
     */
    public function destroy(ThematicArea $area): RedirectResponse
    {
        $images = SiteSetting::storedThematicAreaImages();
        $replaced = $images[$area->value]['path'] ?? null;

        unset($images[$area->value]);

        SiteSetting::store([SiteSetting::ThematicAreaImages => $images]);

        if ($replaced) {
            Storage::disk('public')->delete($replaced);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The :area photograph is back to the original.', ['area' => $area->label()])]);

        return back();
    }
}

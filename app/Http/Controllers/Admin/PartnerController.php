<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\StoresPublicUploads;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePartnerRequest;
use App\Http\Resources\AdminPartnerResource;
use App\Models\Partner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PartnerController extends Controller
{
    use StoresPublicUploads;

    /**
     * Every partner, hidden ones included, in website order.
     */
    public function index(): Response
    {
        return Inertia::render('admin/partners/Index', [
            'partners' => AdminPartnerResource::collection(Partner::query()->ordered()->get())->resolve(),
        ]);
    }

    /**
     * The form for a new partner.
     */
    public function create(): Response
    {
        return Inertia::render('admin/partners/Form', [
            'partner' => null,
        ]);
    }

    /**
     * Add a partner. Editors who may not publish save it as a draft.
     */
    public function store(SavePartnerRequest $request): RedirectResponse
    {
        $partner = new Partner;

        $this->save($request, $partner);

        Inertia::flash('toast', ['type' => 'success', 'message' => $partner->isPublished()
            ? __(':name was added to Our Partners.', ['name' => $partner->name])
            : __(':name was saved as a draft.', ['name' => $partner->name])]);

        return to_route('admin.partners.index');
    }

    /**
     * The form for an existing partner.
     */
    public function edit(Partner $partner): Response
    {
        return Inertia::render('admin/partners/Form', [
            'partner' => AdminPartnerResource::make($partner)->resolve(),
        ]);
    }

    /**
     * Update a partner, replacing or removing its logo. A partner that is
     * live can only be changed by administrators who can publish.
     */
    public function update(SavePartnerRequest $request, Partner $partner): RedirectResponse
    {
        Gate::authorize('change-website-content', $partner);

        $this->save($request, $partner);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was saved.', ['name' => $partner->name])]);

        return to_route('admin.partners.index');
    }

    /**
     * Remove a partner and its logo.
     */
    public function destroy(Partner $partner): RedirectResponse
    {
        Gate::authorize('change-website-content', $partner);

        $partner->delete();

        if ($partner->logo_path) {
            Storage::disk('public')->delete($partner->logo_path);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was removed from Our Partners.', ['name' => $partner->name])]);

        return to_route('admin.partners.index');
    }

    /**
     * Fill, store the logo for, and save a partner.
     */
    private function save(SavePartnerRequest $request, Partner $partner): void
    {
        $replacedLogo = null;

        $partner->fill([
            'name' => $request->string('name')->squish()->toString(),
            'website_url' => $request->filled('website_url') ? $request->string('website_url')->trim()->toString() : null,
            'sort_order' => $request->integer('sort_order'),
        ]);
        $partner->publishWhenPermitted($request->boolean('is_published'), $request->user());

        if ($logo = $request->file('logo')) {
            $replacedLogo = $partner->logo_path;
            $partner->logo_path = $this->storeUpload($logo, 'partners');
        } elseif ($request->boolean('remove_logo')) {
            $replacedLogo = $partner->logo_path;
            $partner->logo_path = null;
        }

        $partner->save();

        if ($replacedLogo) {
            Storage::disk('public')->delete($replacedLogo);
        }
    }
}

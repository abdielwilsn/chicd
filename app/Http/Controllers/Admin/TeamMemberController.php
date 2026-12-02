<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\StoresPublicUploads;
use App\Enums\TeamSection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReorderTeamMembersRequest;
use App\Http\Requests\Admin\SaveTeamMemberRequest;
use App\Http\Requests\Admin\UpdateTeamPageVisibilityRequest;
use App\Http\Resources\AdminTeamMemberResource;
use App\Models\SiteSetting;
use App\Models\TeamMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class TeamMemberController extends Controller
{
    use StoresPublicUploads;

    /**
     * Everyone on the Leadership & Team page, hidden people included, in
     * website order.
     */
    public function index(): Response
    {
        return Inertia::render('admin/team/Index', [
            'members' => AdminTeamMemberResource::collection(
                TeamMember::query()->orderBy('section')->ordered()->get()
            )->resolve(),
            'isPageVisible' => SiteSetting::showsTeamPage(),
        ]);
    }

    /**
     * Show or hide the whole Leadership & Team page. Hidden, it is left out
     * of the menus and visitors cannot open it.
     */
    public function updatePageVisibility(UpdateTeamPageVisibilityRequest $request): RedirectResponse
    {
        $isVisible = $request->boolean('is_visible');

        SiteSetting::store([SiteSetting::ShowTeamPage => $isVisible]);

        Inertia::flash('toast', ['type' => 'success', 'message' => $isVisible
            ? __('The Leadership & Team page is now on the website.')
            : __('The Leadership & Team page is now hidden from visitors.')]);

        return back();
    }

    /**
     * Put people in a new order, first to last. Live profiles can only be
     * rearranged by administrators who can publish.
     */
    public function reorder(ReorderTeamMembersRequest $request): RedirectResponse
    {
        $ids = $request->orderedIds();
        $members = TeamMember::query()->whereKey($ids)->get()->keyBy('id');

        foreach ($members as $member) {
            Gate::authorize('change-website-content', $member);
        }

        DB::transaction(function () use ($ids, $members): void {
            foreach ($ids as $position => $id) {
                $members[$id]->forceFill(['sort_order' => $position + 1])->save();
            }
        });

        return back();
    }

    /**
     * The form for a new team member.
     */
    public function create(): Response
    {
        return Inertia::render('admin/team/Form', [
            'member' => null,
            'sections' => $this->sectionOptions(),
        ]);
    }

    /**
     * Add someone to the Leadership & Team page.
     */
    public function store(SaveTeamMemberRequest $request): RedirectResponse
    {
        $member = new TeamMember;

        $this->save($request, $member);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was added to the team page.', ['name' => $member->name])]);

        return to_route('admin.team.index');
    }

    /**
     * The form for an existing team member.
     */
    public function edit(TeamMember $teamMember): Response
    {
        return Inertia::render('admin/team/Form', [
            'member' => AdminTeamMemberResource::make($teamMember)->resolve(),
            'sections' => $this->sectionOptions(),
        ]);
    }

    /**
     * Update a team member, replacing or removing their photograph.
     */
    public function update(SaveTeamMemberRequest $request, TeamMember $teamMember): RedirectResponse
    {
        Gate::authorize('change-website-content', $teamMember);

        $this->save($request, $teamMember);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was saved.', ['name' => $teamMember->name])]);

        return to_route('admin.team.index');
    }

    /**
     * Remove someone and their photograph from the team page.
     */
    public function destroy(TeamMember $teamMember): RedirectResponse
    {
        Gate::authorize('change-website-content', $teamMember);

        $teamMember->delete();

        if ($teamMember->photo_path) {
            Storage::disk('public')->delete($teamMember->photo_path);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was removed from the team page.', ['name' => $teamMember->name])]);

        return to_route('admin.team.index');
    }

    /**
     * Fill, store the photograph for, and save a team member.
     */
    private function save(SaveTeamMemberRequest $request, TeamMember $member): void
    {
        $replacedPhoto = null;

        $member->fill([
            'name' => $request->string('name')->toString(),
            'position' => $request->string('position')->toString(),
            'section' => $request->enum('section', TeamSection::class),
            'bio' => $request->filled('bio') ? $request->string('bio')->toString() : null,
            'sort_order' => $request->integer('sort_order'),
        ]);
        $member->publishWhenPermitted($request->boolean('is_published'), $request->user());

        if ($photo = $request->file('photo')) {
            $replacedPhoto = $member->photo_path;
            $member->photo_path = $this->storeUpload($photo, 'team');
        } elseif ($request->boolean('remove_photo')) {
            $replacedPhoto = $member->photo_path;
            $member->photo_path = null;
        }

        $member->save();

        if ($replacedPhoto) {
            Storage::disk('public')->delete($replacedPhoto);
        }
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function sectionOptions(): array
    {
        return array_map(fn (TeamSection $section): array => [
            'value' => $section->value,
            'label' => $section->label(),
        ], TeamSection::cases());
    }
}

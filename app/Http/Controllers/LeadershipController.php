<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Enums\TeamSection;
use App\Http\Resources\TeamMemberResource;
use App\Models\SiteSetting;
use App\Models\TeamMember;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LeadershipController extends Controller
{
    /**
     * Show the Leadership & Team page with the people currently listed,
     * grouped by section. While the page is hidden, only administrators who
     * edit the website can open it, to check it before it is shown.
     */
    public function __invoke(Request $request): Response
    {
        $isHidden = ! SiteSetting::showsTeamPage();

        abort_if($isHidden && ! $request->user()?->hasPermission(Permission::EditWebsite), 404);

        $members = TeamMember::query()->published()->ordered()->get();

        return Inertia::render('site/about/Leadership', [
            'isHiddenFromVisitors' => $isHidden,
            'teamSections' => array_values(collect(TeamSection::cases())
                ->map(fn (TeamSection $section): array => [
                    'section' => $section->value,
                    'label' => $section->label(),
                    'members' => TeamMemberResource::collection(
                        $members->where('section', $section)->values()
                    )->resolve(),
                ])
                ->filter(fn (array $group): bool => $group['members'] !== [])
                ->all()),
        ]);
    }
}

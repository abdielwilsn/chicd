<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaItemResource;
use App\Http\Resources\PartnerResource;
use App\Http\Resources\ProgrammeResource;
use App\Models\MediaItem;
use App\Models\OrganisationStatistic;
use App\Models\Partner;
use App\Models\Programme;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Show the home page with the gallery items chosen for the hero, the
     * "at a glance" figures, the published programmes and the partners.
     */
    public function __invoke(): Response
    {
        return Inertia::render('site/Home', [
            'heroMedia' => MediaItemResource::collection(
                MediaItem::query()->published()->where('show_in_hero', true)->ordered()->get()
            )->resolve(),
            'statistics' => OrganisationStatistic::query()->visible()->ordered()->get()
                ->map(fn (OrganisationStatistic $statistic): array => $statistic->toDisplay()),
            'flagshipCovers' => MediaItem::flagshipCovers(),
            'programmes' => ProgrammeResource::collection(
                Programme::query()->published()->ordered()->get()
            )->resolve(),
            'partners' => PartnerResource::collection(Partner::query()->published()->ordered()->get())->resolve(),
        ]);
    }
}

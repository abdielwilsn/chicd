<?php

namespace App\Http\Controllers;

use App\Enums\FlagshipProgramme;
use App\Http\Resources\MediaItemResource;
use App\Http\Resources\PostResource;
use App\Http\Resources\ProgrammeResource;
use App\Models\MediaItem;
use App\Models\Post;
use App\Models\Programme;
use Inertia\Inertia;
use Inertia\Response;

class ProgrammeController extends Controller
{
    /**
     * Show Our Work: the thematic areas, the flagship programmes followed by
     * any added programmes, and the latest updates.
     */
    public function index(): Response
    {
        return Inertia::render('site/work/Index', [
            'flagshipCovers' => MediaItem::flagshipCovers(),
            'programmes' => ProgrammeResource::collection(
                Programme::query()->published()->ordered()->get()
            )->resolve(),
            'latestPosts' => PostResource::collection(
                Post::query()->published()->latest('published_at')->limit(3)->get()
            )->resolve(),
        ]);
    }

    /**
     * Show the Show Up Ready to Learn page with its photographs.
     */
    public function surl(): Response
    {
        return $this->flagship(FlagshipProgramme::Surl, 'site/work/Surl');
    }

    /**
     * Show the Safe Housing page with its photographs.
     */
    public function safeHousing(): Response
    {
        return $this->flagship(FlagshipProgramme::SafeHousing, 'site/work/SafeHousing');
    }

    /**
     * Show an added programme on the standard programme page, with the
     * photographs shown under it.
     */
    public function show(Programme $programme): Response
    {
        abort_unless($programme->isPublished(), 404);

        return Inertia::render('site/work/Programme', [
            'programme' => ProgrammeResource::make($programme)->resolve(),
            'photos' => MediaItemResource::collection(MediaItem::shownOnProgrammePage('programme-'.$programme->id))->resolve(),
        ]);
    }

    /**
     * A flagship programme's designed page, with the main photograph and
     * the other photographs chosen for it.
     */
    private function flagship(FlagshipProgramme $programme, string $component): Response
    {
        return Inertia::render($component, [
            'cover' => MediaItem::flagshipCovers()[$programme->value] ?? null,
            'photos' => MediaItemResource::collection(MediaItem::shownOnProgrammePage($programme->value))->resolve(),
        ]);
    }
}

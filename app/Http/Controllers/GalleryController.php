<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaItemResource;
use App\Models\MediaItem;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    /**
     * Show the published photographs and videos chosen for the Media Gallery.
     */
    public function __invoke(): Response
    {
        return Inertia::render('site/resources/Gallery', [
            'items' => MediaItemResource::collection(MediaItem::query()->inGallery()->with('programme')->ordered()->get())->resolve(),
        ]);
    }
}

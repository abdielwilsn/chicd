<?php

namespace App\Http\Controllers;

use App\Http\Resources\PartnerResource;
use App\Models\Partner;
use Inertia\Inertia;
use Inertia\Response;

class PartnershipsController extends Controller
{
    /**
     * The Partnerships page, with the partners published in the admin area.
     */
    public function __invoke(): Response
    {
        return Inertia::render('site/involved/Partnerships', [
            'partners' => PartnerResource::collection(Partner::query()->published()->ordered()->get())->resolve(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatisticSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveOrganisationStatisticRequest;
use App\Models\OrganisationStatistic;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class OrganisationStatisticController extends Controller
{
    /**
     * The "at a glance" figures, hidden ones included, in page order, and
     * the website records a figure can be counted from.
     */
    public function index(): Response
    {
        return Inertia::render('admin/statistics/Index', [
            'statistics' => OrganisationStatistic::query()->ordered()->get()
                ->map(fn (OrganisationStatistic $statistic): array => $statistic->toAdminDisplay()),
            'sources' => array_map(fn (StatisticSource $source): array => [
                'value' => $source->value,
                'label' => $source->label(),
                'count' => $source->count(),
            ], StatisticSource::cases()),
        ]);
    }

    /**
     * Add a figure to the home page.
     */
    public function store(SaveOrganisationStatisticRequest $request): RedirectResponse
    {
        OrganisationStatistic::create($request->statistic());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Figure added to the home page.')]);

        return back();
    }

    /**
     * Change a figure.
     */
    public function update(SaveOrganisationStatisticRequest $request, OrganisationStatistic $statistic): RedirectResponse
    {
        $statistic->update($request->statistic());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Figure saved.')]);

        return back();
    }

    /**
     * Take a figure off the home page.
     */
    public function destroy(OrganisationStatistic $statistic): RedirectResponse
    {
        $statistic->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Figure removed from the home page.')]);

        return back();
    }
}

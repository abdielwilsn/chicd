<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveWorkLocationRequest;
use App\Models\Office;
use App\Models\PublicHoliday;
use App\Models\SiteSetting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class WorkLocationController extends Controller
{
    /**
     * The attendance settings page: the approved work locations and the
     * staff assigned to each, and the public holidays from the start of last
     * year onwards. Each part is shown to administrators with its permission.
     */
    public function index(Request $request): Response
    {
        $administrator = $request->user();

        abort_unless($administrator->hasPermission(Permission::ManageWorkLocations) || $administrator->hasPermission(Permission::ManageWorkingHours), 403);

        return Inertia::render('admin/attendance-settings/Index', [
            'locations' => fn () => ! $administrator->hasPermission(Permission::ManageWorkLocations) ? [] : Office::query()->with('assignedStaff:id,name')->withCount('attendances')->orderByDesc('is_for_everyone')->orderBy('name')->get()
                ->map(fn (Office $office): array => [
                    'id' => $office->id,
                    'name' => $office->name,
                    'address' => $office->address,
                    'latitude' => $office->latitude,
                    'longitude' => $office->longitude,
                    'geofence_radius_metres' => $office->geofence_radius_metres,
                    'is_for_everyone' => $office->is_for_everyone,
                    'staff' => $office->assignedStaff->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name])->values(),
                    'attendances_count' => $office->attendances_count,
                ])->all(),
            'holidays' => fn () => ! $administrator->hasPermission(Permission::ManageWorkingHours) ? [] : PublicHoliday::query()
                ->whereDate('date', '>=', now(config('chicd.timezone'))->subYear()->startOfYear()->toDateString())
                ->orderBy('date')
                ->get()
                ->map(fn (PublicHoliday $holiday): array => [
                    'id' => $holiday->id,
                    'date' => $holiday->date->toDateString(),
                    'label' => $holiday->date->format('D j M Y'),
                    'name' => $holiday->name,
                ])
                ->all(),
            'organisationHours' => fn () => ! $administrator->hasPermission(Permission::ManageWorkingHours) ? null : [
                'current' => SiteSetting::workingHoursOn(now(config('chicd.timezone'))->toDateString()),
                'changes' => collect(SiteSetting::savedWorkingHours())->map(fn (array $change): array => [
                    ...$change,
                    'label' => CarbonImmutable::parse($change['from'])->format('j F Y'),
                    'canRemove' => $change['from'] >= SiteSetting::earliestHoursChange(),
                ])->all(),
                'earliest' => SiteSetting::earliestHoursChange(),
                'today' => now(config('chicd.timezone'))->toDateString(),
            ],
            'fieldProgrammes' => fn () => $administrator->hasPermission(Permission::ManageWorkingHours) ? SiteSetting::fieldProgrammes() : [],
            'colleagues' => fn () => User::query()->whereNull('deactivated_at')->orderBy('name')->get(['id', 'name', 'staff_number', 'job_title'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'detail' => collect([$user->staff_number, $user->job_title])->filter()->implode(' · '),
                ]),
        ]);
    }

    /**
     * Approve a new work location.
     */
    public function store(SaveWorkLocationRequest $request): RedirectResponse
    {
        $office = DB::transaction(function () use ($request): Office {
            $office = Office::create($request->locationAttributes());
            $office->assignedStaff()->sync($request->staffIds());

            return $office;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was added.', ['name' => $office->name])]);

        return back();
    }

    /**
     * Change a work location, its geofence or who may work there.
     */
    public function update(SaveWorkLocationRequest $request, Office $office): RedirectResponse
    {
        DB::transaction(function () use ($request, $office): void {
            $office->update($request->locationAttributes());
            $office->assignedStaff()->sync($request->staffIds());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was saved.', ['name' => $office->name])]);

        return back();
    }

    /**
     * Remove a location no one has clocked in at. A location with records is
     * kept for them; assigning it to no one retires it instead.
     */
    public function destroy(Office $office): RedirectResponse
    {
        abort_if($office->attendances()->exists(), 409, 'Staff have clocked in at this location, so it is kept with their records. To stop it being used, set it to selected staff and choose no one.');

        $office->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was removed.', ['name' => $office->name])]);

        return back();
    }
}

<?php

namespace App\Http\Middleware;

use App\Enums\LeaveStatus;
use App\Enums\Permission;
use App\Enums\RequestCategory;
use App\Models\LeaveRequest;
use App\Models\OfficeAttendance;
use App\Models\Programme;
use App\Models\RequestEvent;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\PageText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'permissions' => fn (): array => $request->user()?->grantedPermissions() ?? [],
                'reviewsWithMe' => fn (): int => $request->user()
                    ? LeaveRequest::query()->where('status', LeaveStatus::Pending)->where('current_officer_id', $request->user()->id)->count()
                    : 0,
                'isReviewer' => fn (): bool => $request->user() !== null && $this->isReviewer($request->user()),
                'reviewsTimesheets' => fn (): bool => $request->user() !== null
                    && User::query()->timesheetsReviewedBy($request->user())->whereKeyNot($request->user()->id)->exists(),
                'reviewsLocations' => fn (): bool => $request->user() !== null
                    && User::query()->locationsReviewedBy($request->user())->exists(),
                'locationReviewsWithMe' => fn (): int => $request->user()
                    ? OfficeAttendance::query()->awaitingLocationReview()->whereHas('user', fn ($query) => $query->locationsReviewedBy($request->user()))->count()
                    : 0,
                'unreadNotifications' => fn (): int => $request->user()?->unreadNotifications()->count() ?? 0,
            ],
            'site' => [
                'name' => config('chicd.name'),
                'shortName' => config('chicd.short_name'),
                'tagline' => config('chicd.tagline'),
                'contact' => fn (): array => SiteSetting::contact(),
                'mapPin' => fn (): ?array => SiteSetting::mapPin(),
                'thematicImages' => fn (): array => SiteSetting::thematicAreaImages(),
                'showTeamPage' => fn (): bool => SiteSetting::showsTeamPage(),
                'social' => fn (): array => SiteSetting::socialLinks(),
                'menus' => fn (): ?array => SiteSetting::valueOf(SiteSetting::Menus),
                'flagshipProgrammes' => fn (): array => PageText::of(PageText::Programmes)['programmes'],
                'programmes' => fn (): array => $this->programmeLinks(),
            ],
            'pageText' => fn (): array => PageText::forRoute($request->route()?->getName()),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Whether the user reviews requests: an administrator who may review,
     * recommend or approve any kind, a line manager or supervisor, or anyone
     * a request has been sent to.
     */
    protected function isReviewer(User $user): bool
    {
        $reviewPermissions = [Permission::ReviewRequests, ...array_merge(...array_map(
            fn (RequestCategory $category): array => [Permission::recommendFor($category), Permission::approveFor($category)],
            RequestCategory::cases(),
        ))];

        foreach ($reviewPermissions as $permission) {
            if ($user->hasPermission($permission)) {
                return true;
            }
        }

        return User::query()->where('line_manager_id', $user->id)->orWhere('supervisor_id', $user->id)->exists()
            || RequestEvent::query()->where('forwarded_to_id', $user->id)->orWhereHas('recipients', fn ($query) => $query->whereKey($user->id))->exists();
    }

    /**
     * Published added programmes, as links for the Our Work menu.
     *
     * @return list<array{title: string, href: string, description: string|null, image: array{src: string, alt: string}}>
     */
    protected function programmeLinks(): array
    {
        return Programme::query()
            ->published()
            ->ordered()
            ->get(['name', 'slug', 'tagline', 'image_path', 'image_alt'])
            ->map(fn (Programme $programme): array => [
                'title' => $programme->name,
                'href' => route('work.programme', $programme->slug, absolute: false),
                'description' => $programme->tagline,
                'image' => [
                    'src' => Storage::disk('public')->url($programme->image_path),
                    'alt' => $programme->image_alt ?? '',
                ],
            ])
            ->all();
    }
}

<?php

namespace App\Http\Controllers;

use App\Actions\Requests\BuildRequestTimeline;
use App\Actions\Requests\DecideRequest;
use App\Actions\Requests\FindEligibleOfficers;
use App\Actions\Requests\RecommendRequest;
use App\Enums\CommentVisibility;
use App\Enums\LeaveStatus;
use App\Enums\Permission;
use App\Enums\RequestAction;
use App\Enums\RequestCategory;
use App\Http\Requests\DecideRequestRequest;
use App\Http\Requests\RecommendRequestRequest;
use App\Http\Resources\LeaveRequestResource;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\RequestEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class RequestReviewController extends Controller
{
    /**
     * The requests an officer should look at: those with them, those they
     * can act on, those waiting for their response, and, for officers who
     * review all requests, every request within their reach.
     */
    public function index(Request $request, BuildRequestTimeline $buildTimeline): Response
    {
        $officer = $request->user();
        $relations = ['user.department', 'currentOfficer', 'decider'];
        $canReviewAll = $officer->hasPermission(Permission::ReviewRequests);

        $pending = LeaveRequest::query()
            ->where('status', LeaveStatus::Pending)
            ->whereNot('user_id', $officer->id)
            ->with([...$relations, 'events.recipients'])
            ->oldest()
            ->get();

        $withMe = $pending->where('current_officer_id', $officer->id)->values();
        $canActOn = $pending
            ->where('current_officer_id', '!==', $officer->id)
            ->filter(fn (LeaveRequest $leaveRequest): bool => $leaveRequest->canBeDecidedBy($officer)
                || ($leaveRequest->current_officer_id === null && $leaveRequest->canBeRecommendedBy($officer)))
            ->values();

        $awaitingMyResponse = LeaveRequest::query()
            ->whereHas('events', fn (Builder $query) => $query->where('response_required', true)->whereNull('responded_at')->whereHas('recipients', fn (Builder $query) => $query->whereKey($officer->id)))
            ->with([...$relations, 'events.recipients'])
            ->latest()
            ->get()
            ->filter(fn (LeaveRequest $leaveRequest): bool => $buildTimeline->awaitingResponseFrom($leaveRequest, $officer) > 0)
            ->values();

        $handledIds = RequestEvent::query()
            ->where('user_id', $officer->id)
            ->whereIn('action', [RequestAction::RecommendedApproval, RequestAction::RecommendedRejection, RequestAction::Approved, RequestAction::Declined])
            ->latest()
            ->limit(50)
            ->pluck('leave_request_id')
            ->unique()
            ->take(20);

        $filters = [
            'category' => $request->string('category')->toString(),
            'status' => $request->string('status')->toString(),
            'staff' => $request->integer('staff') ?: null,
        ];

        return Inertia::render('reviews/Index', [
            'withMe' => $this->list($withMe),
            'canActOn' => $this->list($canActOn),
            'awaitingMyResponse' => $this->list($awaitingMyResponse),
            'recentlyHandled' => $this->list(LeaveRequest::query()->whereKey($handledIds)->with($relations)->latest('updated_at')->get()),
            'allRequests' => $canReviewAll ? $this->list(
                LeaveRequest::query()
                    ->fromStaffAccessibleBy($officer)
                    ->when(RequestCategory::tryFrom($filters['category']), fn (Builder $query, RequestCategory $category) => $query->inCategory($category))
                    ->when(LeaveStatus::tryFrom($filters['status']), fn (Builder $query, LeaveStatus $status) => $query->where('status', $status))
                    ->when($filters['staff'], fn (Builder $query, int $staffId) => $query->where('user_id', $staffId))
                    ->with($relations)
                    ->latest()
                    ->limit(100)
                    ->get()
            ) : null,
            'filters' => $filters,
            'staffOptions' => $canReviewAll || $officer->hasPermission(Permission::DownloadReports)
                ? User::query()->accessibleBy($officer)->orderBy('name')->get(['id', 'name', 'staff_number', 'job_title'])
                    ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name, 'detail' => collect([$user->staff_number, $user->job_title])->filter()->implode(' · ')])
                : [],
            'departments' => $officer->hasPermission(Permission::DownloadReports)
                ? Department::query()->orderBy('name')->get(['id', 'name'])
                : [],
            'categories' => collect(RequestCategory::cases())->map(fn (RequestCategory $category): array => ['value' => $category->value, 'label' => $category->label()]),
            'statuses' => collect(LeaveStatus::cases())->map(fn (LeaveStatus $status): array => ['value' => $status->value, 'label' => $status->label()]),
        ]);
    }

    /**
     * A request with its history as the officer may see it, and what they
     * can do with it.
     */
    public function show(Request $request, BuildRequestTimeline $buildTimeline, FindEligibleOfficers $findEligibleOfficers, LeaveRequest $leaveRequest): Response
    {
        $officer = $request->user();
        $leaveRequest->load(['user.department', 'user.lineManager:id,name', 'user.supervisor:id,name', 'decider', 'currentOfficer', 'events.recipients']);

        $canRecommend = $officer->can('recommend', $leaveRequest);
        $canComment = $officer->can('comment', $leaveRequest);

        return Inertia::render('reviews/Show', [
            'leaveRequest' => [
                ...LeaveRequestResource::make($leaveRequest)->resolve(),
                'staff_line_manager' => $leaveRequest->user->lineManager?->name,
                'staff_supervisor' => $leaveRequest->user->supervisor?->name,
            ],
            'timeline' => $buildTimeline->handle($leaveRequest, $officer),
            'abilities' => [
                'recommend' => $canRecommend,
                'decide' => $officer->can('decide', $leaveRequest),
                'comment' => $canComment,
                'isWithMe' => $leaveRequest->current_officer_id === $officer->id,
                'hasRecommendingOfficer' => $leaveRequest->events->contains(fn (RequestEvent $event): bool => $event->forwarded_to_id === $officer->id && $event->action->isRecommendation()),
            ],
            'officers' => $canRecommend || $canComment ? $findEligibleOfficers->options($leaveRequest, $officer) : [],
            'visibilities' => collect(CommentVisibility::cases())->map(fn (CommentVisibility $visibility): array => [
                'value' => $visibility->value,
                'label' => $visibility->label(),
                'description' => $visibility->description(),
                'isAddressed' => $visibility->isAddressed(),
            ]),
        ]);
    }

    /**
     * Recommend a request for approval or rejection and forward it to the
     * next officer.
     */
    public function recommend(RecommendRequestRequest $request, RecommendRequest $recommendRequest, LeaveRequest $leaveRequest): RedirectResponse
    {
        $nextOfficer = $request->nextOfficer();

        $recommendRequest->handle(
            $leaveRequest,
            $request->user(),
            $request->recommendation(),
            $nextOfficer,
            $request->filled('note') ? $request->string('note')->toString() : null,
            CommentVisibility::from($request->string('note_visibility')->toString()),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Recommendation recorded and the request sent to :name.', ['name' => $nextOfficer->name])]);

        return to_route('reviews.index');
    }

    /**
     * Approve or decline a request.
     */
    public function decide(DecideRequestRequest $request, DecideRequest $decideRequest, LeaveRequest $leaveRequest): RedirectResponse
    {
        $status = $request->status();

        $decideRequest->handle($leaveRequest, $request->user(), $status, $request->filled('note') ? $request->string('note')->toString() : null);

        Inertia::flash('toast', ['type' => 'success', 'message' => $status === LeaveStatus::Approved
            ? __('Request approved for :name.', ['name' => $leaveRequest->user->name])
            : __('Request declined for :name.', ['name' => $leaveRequest->user->name])]);

        return back();
    }

    /**
     * Requests as list rows.
     *
     * @param  Collection<int, LeaveRequest>  $leaveRequests
     * @return list<array<string, mixed>>
     */
    private function list(Collection $leaveRequests): array
    {
        return LeaveRequestResource::collection($leaveRequests)->resolve();
    }
}

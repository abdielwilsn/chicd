<?php

namespace App\Http\Controllers;

use App\Actions\Requests\BuildRequestTimeline;
use App\Actions\Requests\ExportRequests;
use App\Actions\Requests\SubmitRequest;
use App\Enums\CommentVisibility;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\RequestAction;
use App\Enums\RequestCategory;
use App\Http\Requests\StoreLeaveRequestRequest;
use App\Http\Resources\LeaveRequestResource;
use App\Models\LeaveRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeaveRequestController extends Controller
{
    /**
     * The staff member's leave, absence and permission requests, newest
     * first, and the form to make one.
     */
    public function index(Request $request, BuildRequestTimeline $buildTimeline): Response
    {
        $user = $request->user();
        $leaveRequests = $user->leaveRequests()
            ->with(['user', 'decider', 'currentOfficer', 'events.recipients'])
            ->latest('starts_on')
            ->latest('id')
            ->get();

        return Inertia::render('leave/Index', [
            'leaveRequests' => $leaveRequests->map(fn (LeaveRequest $leaveRequest): array => [
                ...LeaveRequestResource::make($leaveRequest)->resolve(),
                'awaiting_my_response' => $buildTimeline->awaitingResponseFrom($leaveRequest, $user),
            ])->all(),
            'categories' => collect(RequestCategory::cases())->map(fn (RequestCategory $category): array => ['value' => $category->value, 'label' => $category->label()]),
            'types' => collect(LeaveType::cases())->map(fn (LeaveType $type): array => ['value' => $type->value, 'label' => $type->label()]),
            'today' => now(config('chicd.timezone'))->toDateString(),
            'firstOfficer' => ($user->lineManager?->isActive() ? $user->lineManager : null)?->name ?? ($user->supervisor?->isActive() ? $user->supervisor->name : null),
        ]);
    }

    /**
     * Make a request. It goes to the staff member's line manager first.
     */
    public function store(StoreLeaveRequestRequest $request, SubmitRequest $submitRequest): RedirectResponse
    {
        $leaveRequest = $submitRequest->handle($request->user(), $request->requestAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => $leaveRequest->current_officer_id
            ? __('Request sent to :name for review.', ['name' => $leaveRequest->currentOfficer?->name])
            : __('Request sent. An officer will review it.')]);

        return back();
    }

    /**
     * One of the staff member's requests with its progress. Comments and
     * notes meant only for officers are left out.
     */
    public function show(Request $request, BuildRequestTimeline $buildTimeline, LeaveRequest $leaveRequest): Response
    {
        $leaveRequest->load(['user.department', 'decider', 'currentOfficer']);

        return Inertia::render('leave/Show', [
            'leaveRequest' => LeaveRequestResource::make($leaveRequest)->resolve(),
            'timeline' => $buildTimeline->handle($leaveRequest, $request->user()),
        ]);
    }

    /**
     * Withdraw a request that has not been decided yet.
     */
    public function cancel(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        abort_unless($leaveRequest->isPending(), 409, 'This request has already been decided. Ask an admin if your plans have changed.');

        DB::transaction(function () use ($request, $leaveRequest): void {
            $leaveRequest->forceFill(['status' => LeaveStatus::Cancelled, 'current_officer_id' => null])->save();

            $event = $leaveRequest->events()->make([
                'action' => RequestAction::Cancelled,
                'visibility' => CommentVisibility::AllParties,
            ]);
            $event->user_id = $request->user()->id;
            $event->save();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request cancelled.')]);

        return back();
    }

    /**
     * Download the official record of a decided request, for the applicant
     * or an officer on it.
     */
    public function decision(Request $request, ExportRequests $export, LeaveRequest $leaveRequest): HttpResponse
    {
        abort_unless(in_array($leaveRequest->status, [LeaveStatus::Approved, LeaveStatus::Declined], true), 404);

        return $export->decisionRecord($leaveRequest, $request->user());
    }

    /**
     * Download the staff member's own request history.
     */
    public function history(Request $request, ExportRequests $export, string $format): HttpResponse|StreamedResponse
    {
        $user = $request->user();

        return $export->history(
            $format,
            $user->leaveRequests()->with(['user.department', 'decider'])->orderBy('starts_on')->orderBy('id')->get(),
            'Request history — '.$user->name,
            'chicd-request-history-'.Str::slug($user->name),
        );
    }
}

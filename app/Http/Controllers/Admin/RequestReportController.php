<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Requests\ExportRequests;
use App\Enums\LeaveStatus;
use App\Enums\RequestCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExportRequestsRequest;
use App\Models\LeaveRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RequestReportController extends Controller
{
    /**
     * Download the request history of one, several or all staff within the
     * administrator's reach, optionally of one kind, status, unit or period.
     * Staff outside their reach are left out even when chosen.
     */
    public function export(ExportRequestsRequest $request, ExportRequests $export, string $format): Response|StreamedResponse
    {
        $staffIds = array_map(intval(...), $request->validated('staff_ids') ?? []);

        $leaveRequests = LeaveRequest::query()
            ->fromStaffAccessibleBy($request->user())
            ->when($staffIds !== [], fn (Builder $query) => $query->whereIn('user_id', $staffIds))
            ->when($request->validated('department_id'), fn (Builder $query, int $departmentId) => $query->whereHas('user', fn (Builder $query) => $query->where('department_id', $departmentId)))
            ->when($request->validated('category'), fn (Builder $query, string $category) => $query->inCategory(RequestCategory::from($category)))
            ->when($request->validated('status'), fn (Builder $query, string $status) => $query->where('status', LeaveStatus::from($status)))
            ->when($request->validated('from'), fn (Builder $query, string $from) => $query->whereDate('ends_on', '>=', $from))
            ->when($request->validated('to'), fn (Builder $query, string $to) => $query->whereDate('starts_on', '<=', $to))
            ->with(['user.department', 'decider'])
            ->join('users', 'users.id', '=', 'leave_requests.user_id')
            ->orderBy('users.name')
            ->orderBy('leave_requests.starts_on')
            ->select('leave_requests.*')
            ->get();

        return $export->history($format, $leaveRequests, 'Leave, absence and permission history', 'chicd-request-history-'.now(config('chicd.timezone'))->format('Y-m-d'));
    }
}

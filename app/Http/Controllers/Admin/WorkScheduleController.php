<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreWorkScheduleExceptionRequest;
use App\Http\Requests\Admin\UpdateWorkScheduleRequest;
use App\Models\User;
use App\Models\WorkScheduleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WorkScheduleController extends Controller
{
    /**
     * Set a staff member's weekly working hours, or return them to the
     * organisation's hours. Lateness and absence are worked out from them.
     */
    public function update(UpdateWorkScheduleRequest $request, User $user): RedirectResponse
    {
        $user->forceFill(['work_schedule' => $request->schedule()])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name\'s working hours were saved.', ['name' => $user->name])]);

        return back();
    }

    /**
     * Give a staff member different hours on one day, or the day off,
     * replacing any change already made for that day.
     */
    public function storeException(StoreWorkScheduleExceptionRequest $request, User $user): RedirectResponse
    {
        $date = $request->string('date')->toString();
        $isDayOff = $request->boolean('is_day_off');

        $exception = $user->workScheduleExceptions()->whereDate('date', $date)->first() ?? $user->workScheduleExceptions()->make(['date' => $date]);
        $exception->fill([
            'starts_at' => $isDayOff ? null : $request->string('starts_at')->toString(),
            'ends_at' => $isDayOff ? null : $request->string('ends_at')->toString(),
            'note' => $request->filled('note') ? $request->string('note')->toString() : null,
        ]);
        $exception->created_by = $request->user()->id;
        $exception->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Hours for :date saved.', ['date' => $exception->date->format('D j M Y')])]);

        return back();
    }

    /**
     * Remove a change to one day, so the weekly hours apply again.
     */
    public function destroyException(Request $request, User $user, WorkScheduleException $workScheduleException): RedirectResponse
    {
        $workScheduleException->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The usual hours apply on :date again.', ['date' => $workScheduleException->date->format('D j M Y')])]);

        return back();
    }
}

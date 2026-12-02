<?php

namespace App\Http\Resources;

use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A leave, absence or permission request, for the staff member who made it
 * or for the officers reviewing it. Its history is sent separately, through
 * BuildRequestTimeline, so that comment visibility is checked.
 *
 * @mixin LeaveRequest
 */
class LeaveRequestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $timezone = config('chicd.timezone');

        return [
            'id' => $this->id,
            'reference' => $this->reference(),
            'category' => $this->category->value,
            'category_label' => $this->category->requestLabel(),
            'type' => $this->type?->value,
            'custom_type' => $this->custom_type,
            'type_label' => $this->typeLabel(),
            'starts_on' => $this->starts_on->toDateString(),
            'ends_on' => $this->ends_on->toDateString(),
            'starts_at_time' => $this->starts_at_time,
            'ends_at_time' => $this->ends_at_time,
            'dates' => $this->starts_on->equalTo($this->ends_on)
                ? $this->starts_on->format('D j M Y')
                : $this->starts_on->format('D j M').' – '.$this->ends_on->format('D j M Y'),
            'calendar_days' => (int) $this->starts_on->diffInDays($this->ends_on) + 1,
            'reason' => $this->reason,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'decision_note' => $this->decision_note,
            'decided_by' => $this->relationLoaded('decider') ? $this->decider?->name : null,
            'decided_at' => $this->decided_at?->setTimezone($timezone)->format('j M Y, H:i'),
            'current_officer' => $this->relationLoaded('currentOfficer') ? $this->currentOfficer?->name : null,
            'requested_at' => $this->created_at?->setTimezone($timezone)->format('j M Y, H:i'),
            'staff_name' => $this->relationLoaded('user') ? $this->user->name : null,
            'staff_number' => $this->relationLoaded('user') ? $this->user->staff_number : null,
            'staff_job_title' => $this->relationLoaded('user') ? $this->user->job_title : null,
            'staff_department' => $this->relationLoaded('user') && $this->user->relationLoaded('department') ? $this->user->department?->name : null,
            'staff_id' => $this->user_id,
        ];
    }
}

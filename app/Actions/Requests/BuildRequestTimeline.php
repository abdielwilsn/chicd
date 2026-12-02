<?php

namespace App\Actions\Requests;

use App\Enums\RequestAction;
use App\Models\LeaveRequest;
use App\Models\RequestEvent;
use App\Models\User;

/**
 * A request's history as one person may see it. This is the only way the
 * history is read for pages and downloads, so comment visibility is enforced
 * in one place.
 *
 * Entries the person may read appear in full. A step they may not read (such
 * as a recommendation for reviewing officers only) appears without its note
 * or direction, so the applicant can follow progress. Comments they may not
 * read are left out entirely.
 *
 * @phpstan-type TimelineReply array{id: int, author: string, at: string, body: string|null}
 * @phpstan-type TimelineEntry array{id: int, action: string, label: string, author: string, at: string, forwardedTo: string|null, body: string|null, isRestricted: bool, visibility: string|null, recipients: list<string>, allowsReplies: bool, responseRequired: bool, respondedAt: string|null, awaitingMyResponse: bool, canReply: bool, replies: list<TimelineReply>}
 */
class BuildRequestTimeline
{
    /**
     * @return list<TimelineEntry>
     */
    public function handle(LeaveRequest $leaveRequest, User $viewer): array
    {
        $leaveRequest->loadMissing(['user', 'events.author:id,name', 'events.forwardedTo:id,name', 'events.recipients:id,name', 'events.replies.author:id,name']);
        $isApplicant = $viewer->id === $leaveRequest->user_id;
        $timezone = config('chicd.timezone');

        $entries = [];

        foreach ($leaveRequest->events->whereNull('parent_id') as $event) {
            $event->setRelation('leaveRequest', $leaveRequest);
            $isVisible = $event->isVisibleTo($viewer);

            if (! $isVisible && ! $event->action->isStep()) {
                continue;
            }

            $entries[] = [
                'id' => $event->id,
                'action' => $isVisible ? $event->action->value : 'reviewed',
                'label' => $isVisible || ! $event->action->isRecommendation() ? $event->action->label() : 'Reviewed and forwarded',
                'author' => $event->author->name ?? 'A former member of staff',
                'at' => $event->created_at?->setTimezone($timezone)->format('j M Y, H:i') ?? '',
                'forwardedTo' => $event->forwardedTo?->name,
                'body' => $isVisible ? $event->body : null,
                'isRestricted' => ! $isVisible && $event->body !== null,
                'visibility' => $isVisible && ! $isApplicant ? $event->visibility->label() : null,
                'recipients' => $isVisible && ! $isApplicant ? $event->recipients->pluck('name')->all() : [],
                'allowsReplies' => $isVisible && $event->allows_replies,
                'responseRequired' => $isVisible && $event->response_required,
                'respondedAt' => $isVisible ? $event->responded_at?->setTimezone($timezone)->format('j M Y, H:i') : null,
                'awaitingMyResponse' => $isVisible && $event->isAwaitingResponseFrom($viewer),
                'canReply' => $isVisible && $event->allows_replies && ! $event->action->isStep(),
                'replies' => $isVisible ? $event->replies->map(fn (RequestEvent $reply): array => [
                    'id' => $reply->id,
                    'author' => $reply->author->name ?? 'A former member of staff',
                    'at' => $reply->created_at?->setTimezone($timezone)->format('j M Y, H:i') ?? '',
                    'body' => $reply->body,
                ])->values()->all() : [],
            ];
        }

        return $entries;
    }

    /**
     * The comments and clarification requests waiting for someone's
     * response on a request.
     */
    public function awaitingResponseFrom(LeaveRequest $leaveRequest, User $user): int
    {
        return $leaveRequest->events
            ->where('response_required', true)
            ->filter(fn (RequestEvent $event): bool => $event->action !== RequestAction::Replied && $event->isAwaitingResponseFrom($user))
            ->count();
    }
}

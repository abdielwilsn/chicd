<?php

namespace App\Actions\Requests;

use App\Enums\CommentVisibility;
use App\Enums\RequestAction;
use App\Models\LeaveRequest;
use App\Models\RequestEvent;
use App\Models\User;
use App\Notifications\RequestActivity;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Adds an officer's comment or clarification request to a request, and a
 * reply to either. Only the people who may see what was written are told
 * about it; those asked to respond are told so.
 */
class CommentOnRequest
{
    /**
     * Add a comment, or a clarification request (a comment that needs a
     * response), seen only by the chosen parties.
     *
     * @param  list<int>  $recipientIds  The officers chosen for "selected officers", or the recommending officer
     */
    public function handle(LeaveRequest $leaveRequest, User $author, string $body, CommentVisibility $visibility, array $recipientIds, bool $allowsReplies, bool $responseRequired, bool $isClarification): RequestEvent
    {
        $event = DB::transaction(function () use ($leaveRequest, $author, $body, $visibility, $recipientIds, $allowsReplies, $responseRequired, $isClarification): RequestEvent {
            $event = $leaveRequest->events()->make([
                'action' => $isClarification ? RequestAction::ClarificationRequested : RequestAction::Commented,
                'body' => $body,
                'visibility' => $visibility,
                'allows_replies' => $allowsReplies || $responseRequired,
                'response_required' => $responseRequired && $visibility->isAddressed(),
            ]);
            $event->user_id = $author->id;
            $event->save();

            if (in_array($visibility, [CommentVisibility::RecommendingOfficer, CommentVisibility::SelectedOfficers], true)) {
                $event->recipients()->sync($recipientIds);
            }

            return $event;
        });

        $leaveRequest->unsetRelation('events');
        $event->setRelation('leaveRequest', $leaveRequest);

        foreach ($this->audience($leaveRequest, $event, $author) as $recipient) {
            $recipient->notify(new RequestActivity(
                $leaveRequest,
                $event->isAwaitingResponseFrom($recipient) ? RequestActivity::ResponseRequested : RequestActivity::Commented,
                $author,
            ));
        }

        return $event;
    }

    /**
     * Reply to a comment or clarification request. A reply from someone who
     * was asked to respond counts as their response.
     */
    public function reply(RequestEvent $parent, User $author, string $body): RequestEvent
    {
        $leaveRequest = $parent->leaveRequest;

        $reply = DB::transaction(function () use ($parent, $author, $body, $leaveRequest): RequestEvent {
            $reply = $leaveRequest->events()->make([
                'action' => RequestAction::Replied,
                'body' => $body,
                'visibility' => $parent->visibility,
            ]);
            $reply->user_id = $author->id;
            $reply->parent_id = $parent->id;
            $reply->save();

            if ($parent->isAwaitingResponseFrom($author)) {
                $parent->forceFill(['responded_at' => now()])->save();
            }

            return $reply;
        });

        $parentAuthor = $parent->author;

        if ($parentAuthor !== null && ! $parentAuthor->is($author) && $parent->isVisibleTo($parentAuthor)) {
            $parentAuthor->notify(new RequestActivity($leaveRequest, RequestActivity::Replied, $author));
        }

        return $reply;
    }

    /**
     * Who to tell about a new comment: the people it is addressed to, or for
     * a comment to all parties or reviewing officers, everyone taking part so
     * far (the applicant only for all parties). Never the author, and only
     * people who may read it.
     *
     * @return Collection<int, User>
     */
    private function audience(LeaveRequest $leaveRequest, RequestEvent $event, User $author): Collection
    {
        $ids = match ($event->visibility) {
            CommentVisibility::AllParties => [$leaveRequest->user_id, ...$this->participantIds($leaveRequest)],
            CommentVisibility::ReviewingOfficers => $this->participantIds($leaveRequest),
            default => $event->addresseeIds(),
        };

        return User::query()
            ->whereIn('id', array_unique($ids))
            ->whereKeyNot($author->id)
            ->whereNull('deactivated_at')
            ->get()
            ->filter(fn (User $user): bool => $event->isVisibleTo($user))
            ->values();
    }

    /**
     * The officers who have taken part in the request so far.
     *
     * @return list<int>
     */
    private function participantIds(LeaveRequest $leaveRequest): array
    {
        return $leaveRequest->events
            ->flatMap(fn (RequestEvent $event): array => [$event->user_id, $event->forwarded_to_id])
            ->push($leaveRequest->current_officer_id)
            ->filter(fn (?int $id): bool => $id !== null && $id !== $leaveRequest->user_id)
            ->unique()
            ->values()
            ->all();
    }
}

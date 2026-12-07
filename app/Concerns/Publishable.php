<?php

namespace App\Concerns;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Website content that is either published or kept as a draft, using a
 * nullable published_at timestamp.
 */
trait Publishable
{
    /**
     * Only records that have been published and are visible to the public.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /**
     * Whether visitors can see this record.
     */
    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->isPast();
    }

    /**
     * Publish or unpublish the record. Re-saving published content keeps its
     * original publish date.
     */
    public function publishWhen(bool $shouldPublish): void
    {
        $this->published_at = match (true) {
            ! $shouldPublish => null,
            $this->isPublished() => $this->published_at,
            default => now(),
        };
    }

    /**
     * Apply an editor's publish choice. Editors who may not publish leave the
     * record as it is: new content stays a draft until someone who may
     * publish it does.
     */
    public function publishWhenPermitted(bool $shouldPublish, User $editor): void
    {
        if ($editor->hasPermission(Permission::PublishWebsite)) {
            $this->publishWhen($shouldPublish);
        }
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePublicationStateRequest;
use App\Models\MediaItem;
use App\Models\Opportunity;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Programme;
use App\Models\Publication;
use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ContentPublicationController extends Controller
{
    /**
     * The kinds of website content that can be published, by the name used
     * in their admin URLs, with the permission that manages each.
     *
     * @var array<string, array{0: class-string<Model>, 1: Permission}>
     */
    public const array ContentTypes = [
        'news' => [Post::class, Permission::EditWebsite],
        'publications' => [Publication::class, Permission::EditWebsite],
        'opportunities' => [Opportunity::class, Permission::EditWebsite],
        'team' => [TeamMember::class, Permission::EditWebsite],
        'gallery' => [MediaItem::class, Permission::EditWebsite],
        'partners' => [Partner::class, Permission::EditWebsite],
        'programmes' => [Programme::class, Permission::ManageProgrammes],
    ];

    /**
     * Publish or unpublish a piece of content without changing anything
     * else. Unpublished content is kept, hidden from visitors, and can be
     * published again.
     */
    public function update(UpdatePublicationStateRequest $request, string $contentType, int $id): RedirectResponse
    {
        [$modelClass, $permission] = self::ContentTypes[$contentType];

        abort_unless($request->user()->hasPermission($permission), 403);

        /** @var Post|Publication|Opportunity|TeamMember|MediaItem|Partner|Programme $content */
        $content = $modelClass::query()->findOrFail($id);
        $shouldPublish = $request->boolean('is_published');

        $content->publishWhen($shouldPublish);
        $content->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => $shouldPublish
            ? __('Published: visitors can see it now.')
            : __('Unpublished: it is hidden from visitors and kept here as a draft.')]);

        return back();
    }
}

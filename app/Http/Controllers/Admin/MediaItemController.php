<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\StoresPublicUploads;
use App\Enums\MediaType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReorderMediaItemsRequest;
use App\Http\Requests\Admin\SaveMediaItemRequest;
use App\Http\Resources\AdminMediaItemResource;
use App\Models\MediaItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class MediaItemController extends Controller
{
    use StoresPublicUploads;

    /**
     * Every photograph and video in display order, optionally only those
     * shown under one programme or in the gallery alone.
     */
    public function index(Request $request): Response
    {
        $placements = MediaItem::placementOptions();
        $under = $request->has('under') && in_array($request->string('under')->toString(), array_column($placements, 'value'), true)
            ? $request->string('under')->toString()
            : null;

        return Inertia::render('admin/gallery/Index', [
            'items' => AdminMediaItemResource::collection(
                MediaItem::query()
                    ->with('programme:id,name')
                    ->when($under !== null, fn ($query) => $query->shownUnder($under))
                    ->ordered()
                    ->get()
            )->resolve(),
            'under' => $under,
            'placements' => $placements,
        ]);
    }

    /**
     * The form for new photographs or a video.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('admin/gallery/Form', [
            'item' => null,
            'placements' => MediaItem::placementOptions(),
            'under' => $request->string('under')->toString(),
            'maxUploadBytes' => $this->maxUploadBytes(),
        ]);
    }

    /**
     * Upload photographs or a video, each placed where the admin chose.
     * New items go after those already there.
     */
    public function store(SaveMediaItemRequest $request): RedirectResponse
    {
        $type = $request->enum('type', MediaType::class);
        $placement = $request->placement();
        $nextPosition = $request->filled('sort_order')
            ? $request->integer('sort_order')
            : (int) MediaItem::query()->max('sort_order') + 1;

        $items = DB::transaction(function () use ($request, $type, $placement, $nextPosition): array {
            $items = [];

            foreach (array_values($request->validated('items')) as $index => $upload) {
                /** @var UploadedFile $file */
                $file = $upload['file'];

                $item = new MediaItem([
                    'caption' => filled($upload['caption'] ?? null) ? $upload['caption'] : null,
                    'alt_text' => filled($upload['alt_text'] ?? null) ? $upload['alt_text'] : null,
                    'show_in_hero' => $request->boolean('show_in_hero'),
                    'sort_order' => $nextPosition + $index,
                ]);
                $item->type = $type;
                $item->file_path = $this->storeUpload($file, 'gallery');
                $item->file_size = $file->getSize();
                $item->placeUnder($placement);
                $item->show_in_gallery = $request->showsInGallery();
                $item->is_cover = $index === 0 && $type === MediaType::Photo && $item->flagship_programme !== null && $request->boolean('is_cover');
                $item->publishWhenPermitted($request->boolean('is_published', true), $request->user());

                if ($type === MediaType::Video && $poster = $request->file('poster')) {
                    $item->poster_path = $this->storeUpload($poster, 'gallery/posters');
                }

                $item->save();
                $this->keepOnlyCover($item);
                $items[] = $item;
            }

            return $items;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice(
            '{1} The :type was added.|[2,*] :count photos were added.',
            count($items),
            ['type' => strtolower($type->label()), 'count' => count($items)],
        )]);

        return to_route('admin.gallery.index', $placement !== MediaItem::GalleryOnly ? ['under' => $placement] : []);
    }

    /**
     * The form for an existing gallery item.
     */
    public function edit(MediaItem $mediaItem): Response
    {
        return Inertia::render('admin/gallery/Form', [
            'item' => AdminMediaItemResource::make($mediaItem->load('programme:id,name'))->resolve(),
            'placements' => MediaItem::placementOptions(),
            'under' => $mediaItem->placement(),
            'maxUploadBytes' => $this->maxUploadBytes(),
        ]);
    }

    /**
     * Update a gallery item: its details, where it is shown, whether it is
     * published, and optionally its file or a video's poster image.
     */
    public function update(SaveMediaItemRequest $request, MediaItem $mediaItem): RedirectResponse
    {
        Gate::authorize('change-website-content', $mediaItem);

        $replacedFiles = [];

        $mediaItem->fill([
            'caption' => $request->filled('caption') ? $request->string('caption')->toString() : null,
            'alt_text' => $request->filled('alt_text') ? $request->string('alt_text')->toString() : null,
            'show_in_hero' => $request->boolean('show_in_hero'),
            'sort_order' => $request->filled('sort_order') ? $request->integer('sort_order') : $mediaItem->sort_order,
        ]);
        $mediaItem->placeUnder($request->placement());
        $mediaItem->show_in_gallery = $request->showsInGallery();
        $mediaItem->is_cover = $mediaItem->type === MediaType::Photo && $mediaItem->flagship_programme !== null && $request->boolean('is_cover');
        $mediaItem->publishWhenPermitted($request->boolean('is_published', $mediaItem->isPublished()), $request->user());

        if ($file = $request->file('file')) {
            $replacedFiles[] = $mediaItem->file_path;
            $mediaItem->file_path = $this->storeUpload($file, 'gallery');
            $mediaItem->file_size = $file->getSize();
        }

        if ($poster = $request->file('poster')) {
            $replacedFiles[] = $mediaItem->poster_path;
            $mediaItem->poster_path = $this->storeUpload($poster, 'gallery/posters');
        }

        $mediaItem->save();
        $this->keepOnlyCover($mediaItem);

        Storage::disk('public')->delete(array_filter($replacedFiles));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The :type was saved.', ['type' => strtolower($mediaItem->type->label())])]);

        return to_route('admin.gallery.index', $mediaItem->placement() !== MediaItem::GalleryOnly ? ['under' => $mediaItem->placement()] : []);
    }

    /**
     * Put items in a new order, first to last. Live items can only be
     * rearranged by administrators who can publish.
     */
    public function reorder(ReorderMediaItemsRequest $request): RedirectResponse
    {
        $ids = $request->orderedIds();
        $items = MediaItem::query()->whereKey($ids)->get()->keyBy('id');

        foreach ($items as $item) {
            Gate::authorize('change-website-content', $item);
        }

        DB::transaction(function () use ($ids, $items): void {
            foreach ($ids as $position => $id) {
                $items[$id]->forceFill(['sort_order' => $position + 1])->save();
            }
        });

        return back();
    }

    /**
     * Remove a photograph or video and its files from the website.
     */
    public function destroy(MediaItem $mediaItem): RedirectResponse
    {
        Gate::authorize('change-website-content', $mediaItem);

        $mediaItem->delete();
        Storage::disk('public')->delete(array_filter([$mediaItem->file_path, $mediaItem->poster_path]));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The :type was removed from the website.', ['type' => strtolower($mediaItem->type->label())])]);

        return to_route('admin.gallery.index', $mediaItem->placement() !== MediaItem::GalleryOnly ? ['under' => $mediaItem->placement()] : []);
    }

    /**
     * A flagship programme page has one main photograph: choosing a new one
     * replaces the last.
     */
    private function keepOnlyCover(MediaItem $item): void
    {
        if (! $item->is_cover) {
            return;
        }

        MediaItem::query()
            ->whereKeyNot($item->id)
            ->where('flagship_programme', $item->flagship_programme)
            ->where('is_cover', true)
            ->update(['is_cover' => false]);
    }

    /**
     * The largest request the server accepts, in bytes, so the form can
     * stop an upload PHP would discard. Zero means no limit.
     */
    private function maxUploadBytes(): int
    {
        $limit = trim((string) ini_get('post_max_size'));

        if ($limit === '' || ! preg_match('/^(\d+)\s*([KMG]?)/i', $limit, $matches)) {
            return 0;
        }

        return (int) $matches[1] * match (strtoupper($matches[2])) {
            'K' => 1024,
            'M' => 1024 ** 2,
            'G' => 1024 ** 3,
            default => 1,
        };
    }
}

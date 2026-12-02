<?php

namespace App\Models;

use App\Concerns\Publishable;
use App\Enums\FlagshipProgramme;
use App\Enums\MediaType;
use Carbon\CarbonImmutable;
use Database\Factories\MediaItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A photograph or video. It can be shown under a flagship or added
 * programme, in the Media Gallery, and in the home page hero.
 *
 * @property int $id
 * @property MediaType $type
 * @property string|null $caption
 * @property string|null $alt_text
 * @property string $file_path
 * @property int|null $file_size
 * @property string|null $poster_path
 * @property FlagshipProgramme|null $flagship_programme
 * @property int|null $programme_id
 * @property bool $show_in_gallery
 * @property bool $is_cover
 * @property bool $show_in_hero
 * @property int $sort_order
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Programme|null $programme
 */
#[Fillable(['caption', 'alt_text', 'show_in_hero', 'sort_order'])]
class MediaItem extends Model
{
    /** @use HasFactory<MediaItemFactory> */
    use HasFactory, Publishable;

    /**
     * The "Show under" value for items shown only in the Media Gallery.
     */
    public const string GalleryOnly = '';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MediaType::class,
            'file_size' => 'integer',
            'flagship_programme' => FlagshipProgramme::class,
            'show_in_gallery' => 'boolean',
            'is_cover' => 'boolean',
            'show_in_hero' => 'boolean',
            'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * The added programme it is shown under, if any.
     *
     * @return BelongsTo<Programme, $this>
     */
    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    /**
     * Gallery order: the admin's chosen order, then newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->latest('id');
    }

    /**
     * Published items chosen for the Media Gallery.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inGallery(Builder $query): void
    {
        $query->published()->where('show_in_gallery', true);
    }

    /**
     * Items shown under a "Show under" choice, such as "surl" or
     * "programme-12". The empty choice is the Media Gallery alone.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function shownUnder(Builder $query, string $placement): void
    {
        [$flagshipProgramme, $programmeId] = self::parsePlacement($placement);

        $query->where('flagship_programme', $flagshipProgramme)->where('programme_id', $programmeId);
    }

    /**
     * Split a "Show under" value into a flagship programme or an added
     * programme's id. Unknown values mean the Media Gallery alone.
     *
     * @return array{0: FlagshipProgramme|null, 1: int|null}
     */
    public static function parsePlacement(?string $placement): array
    {
        if ($placement !== null && preg_match('/^programme-(\d+)$/', $placement, $matches)) {
            return [null, (int) $matches[1]];
        }

        return [FlagshipProgramme::tryFrom((string) $placement), null];
    }

    /**
     * Place the item under a "Show under" choice. Only flagship programme
     * pages take a main photograph from the gallery.
     */
    public function placeUnder(string $placement): void
    {
        [$this->flagship_programme, $this->programme_id] = self::parsePlacement($placement);

        if ($this->flagship_programme === null) {
            $this->is_cover = false;
        }
    }

    /**
     * The item's "Show under" value.
     */
    public function placement(): string
    {
        return match (true) {
            $this->flagship_programme !== null => $this->flagship_programme->value,
            $this->programme_id !== null => 'programme-'.$this->programme_id,
            default => self::GalleryOnly,
        };
    }

    /**
     * The name of the programme it is shown under, if any.
     */
    public function placementLabel(): ?string
    {
        return $this->flagship_programme?->label() ?? $this->programme?->name;
    }

    /**
     * Every "Show under" choice: the gallery alone, the flagship programmes
     * and the added programmes, drafts included.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function placementOptions(): array
    {
        return [
            ['value' => self::GalleryOnly, 'label' => 'Media Gallery only'],
            ...array_map(fn (FlagshipProgramme $programme): array => [
                'value' => $programme->value,
                'label' => $programme->label(),
            ], FlagshipProgramme::cases()),
            ...Programme::query()->ordered()->get(['id', 'name'])
                ->map(fn (Programme $programme): array => ['value' => 'programme-'.$programme->id, 'label' => $programme->name])
                ->all(),
        ];
    }

    /**
     * The main photograph chosen for each flagship programme page, keyed by
     * programme. Pages without one keep their designed photograph.
     *
     * @return array<string, array{src: string, alt: string}>
     */
    public static function flagshipCovers(): array
    {
        return self::query()
            ->published()
            ->where('is_cover', true)
            ->whereNotNull('flagship_programme')
            ->get()
            ->mapWithKeys(fn (self $item): array => [$item->flagship_programme->value => [
                'src' => Storage::disk('public')->url($item->file_path),
                'alt' => $item->alt_text ?? '',
            ]])
            ->all();
    }

    /**
     * The published photographs and videos shown under a programme, in
     * order, leaving out the page's main photograph.
     *
     * @return Collection<int, self>
     */
    public static function shownOnProgrammePage(string $placement): Collection
    {
        return self::query()->published()->shownUnder($placement)->where('is_cover', false)->ordered()->get();
    }
}

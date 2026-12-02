<?php

namespace App\Http\Resources;

use App\Models\MediaItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin MediaItem
 */
class MediaItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * The programme it is shown under is named only once that programme is
     * published, so draft programmes stay private.
     *
     * @return array{id: int, type: string, caption: string|null, alt: string, url: string, poster_url: string|null, shown_under: string|null, shown_under_label: string|null}
     */
    public function toArray(Request $request): array
    {
        $disk = Storage::disk('public');

        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'caption' => $this->caption,
            'alt' => $this->alt_text ?? '',
            'url' => $disk->url($this->file_path),
            'poster_url' => $this->poster_path ? $disk->url($this->poster_path) : null,
            ...$this->isUnderPublicProgramme()
                ? ['shown_under' => $this->placement(), 'shown_under_label' => $this->placementLabel()]
                : ['shown_under' => null, 'shown_under_label' => null],
        ];
    }

    /**
     * Whether it is shown under a flagship programme or a published added
     * programme.
     */
    private function isUnderPublicProgramme(): bool
    {
        return $this->flagship_programme !== null
            || ($this->programme_id !== null && $this->programme?->isPublished());
    }
}

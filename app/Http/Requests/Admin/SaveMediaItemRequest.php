<?php

namespace App\Http\Requests\Admin;

use App\Enums\MediaType;
use App\Models\MediaItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class SaveMediaItemRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. Several
     * photographs can be added at once, each with its own description and
     * caption; videos are added one at a time. Editing an item can replace
     * its file with another of the same type. Photographs need a description
     * for people using screen readers.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $mediaItem = $this->mediaItem();
        $type = $mediaItem?->type ?? $this->enum('type', MediaType::class);
        $fileRule = $type === MediaType::Video
            ? File::types(['mp4', 'webm'])->max(50 * 1024)
            : File::image()->max(8 * 1024);
        $descriptionRule = $type === MediaType::Photo ? 'required' : 'nullable';

        $fileRules = $mediaItem ? [
            'file' => ['nullable', $fileRule],
            'alt_text' => [$descriptionRule, 'string', 'max:200'],
            'caption' => ['nullable', 'string', 'max:200'],
        ] : [
            'type' => ['required', Rule::enum(MediaType::class)],
            'items' => ['required', 'array', 'min:1', $type === MediaType::Video ? 'max:1' : 'max:20'],
            'items.*.file' => ['required', $fileRule],
            'items.*.alt_text' => [$descriptionRule, 'string', 'max:200'],
            'items.*.caption' => ['nullable', 'string', 'max:200'],
        ];

        return [
            ...$fileRules,
            // The form always sends a poster field, empty for photographs.
            'poster' => ['nullable', $type === MediaType::Video ? File::image()->max(4 * 1024) : 'prohibited'],
            'show_under' => ['nullable', 'string', Rule::in(array_column(MediaItem::placementOptions(), 'value'))],
            'show_in_gallery' => ['boolean'],
            'is_cover' => ['boolean'],
            'show_in_hero' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_published' => ['boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Please choose the photos or video to upload.',
            'items.max' => 'Add up to 20 photos at a time, or one video.',
            'items.*.file.required' => 'Please choose the photo or video to upload.',
            'alt_text.required' => 'Describe the photo for people who cannot see it.',
            'items.*.alt_text.required' => 'Describe each photo for people who cannot see it.',
            'show_under.in' => 'Choose where the photo or video should appear.',
        ];
    }

    /**
     * The "Show under" choice: a programme, or the Media Gallery alone.
     */
    public function placement(): string
    {
        return $this->string('show_under')->toString();
    }

    /**
     * Whether the item also appears in the Media Gallery. An item shown
     * under no programme is always in the gallery, or it would appear
     * nowhere.
     */
    public function showsInGallery(): bool
    {
        return $this->placement() === MediaItem::GalleryOnly || $this->boolean('show_in_gallery');
    }

    /**
     * The gallery item being edited, if any.
     */
    private function mediaItem(): ?MediaItem
    {
        $mediaItem = $this->route('mediaItem');

        return $mediaItem instanceof MediaItem ? $mediaItem : null;
    }
}

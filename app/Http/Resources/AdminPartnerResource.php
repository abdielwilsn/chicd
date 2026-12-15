<?php

namespace App\Http\Resources;

use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A partner as shown in the admin area.
 *
 * @mixin Partner
 */
class AdminPartnerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...PartnerResource::make($this->resource)->resolve(),
            'sort_order' => $this->sort_order,
            'is_published' => $this->isPublished(),
        ];
    }
}

<?php

namespace App\Http\Requests\Admin;

use App\Models\MediaItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReorderMediaItemsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request: the items in
     * their new order, first to last.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer', 'distinct', Rule::exists(MediaItem::class, 'id')],
        ];
    }

    /**
     * The item ids in their new order.
     *
     * @return list<int>
     */
    public function orderedIds(): array
    {
        return array_map(intval(...), array_values($this->input('ids')));
    }
}

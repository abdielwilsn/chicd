<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWebsiteSettingsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. An empty detail is
     * hidden on the website.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'address' => ['nullable', 'string', 'max:500'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
        ];
    }

    /**
     * The contact details to save, keyed by setting. Lines of the address
     * keep their breaks; extra spaces are removed.
     *
     * @return array<string, string>
     */
    public function contactSettings(): array
    {
        $address = collect(preg_split('/\R/', $this->string('address')->toString()))
            ->map(fn (string $line): string => trim(preg_replace('/\s+/', ' ', $line)))
            ->filter()
            ->implode("\n");

        return [
            'contact_address' => $address,
            'contact_email' => $this->string('email')->trim()->toString(),
            'contact_phone' => $this->string('phone')->squish()->toString(),
        ];
    }
}

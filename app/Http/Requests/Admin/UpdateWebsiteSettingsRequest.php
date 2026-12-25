<?php

namespace App\Http\Requests\Admin;

use App\Models\SiteSetting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateWebsiteSettingsRequest extends FormRequest
{
    /**
     * The social networks the website has an icon for.
     */
    private const array Networks = ['facebook', 'instagram', 'tiktok', 'linkedin'];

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
            'map_pin' => ['nullable', 'string', 'max:60'],
            'social' => ['sometimes', 'array:'.implode(',', self::Networks)],
            'social.*' => ['nullable', 'url:http,https', 'max:300'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['social.*.url' => 'Paste the full address, starting with https://.'];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->filled('map_pin') && $this->mapPin() === null) {
                    $validator->errors()->add('map_pin', 'Paste the pin as two numbers separated by a comma, for example 5.0377, 7.9128.');
                }
            },
        ];
    }

    /**
     * The office entrance's map pin, read from "latitude, longitude" as
     * Google Maps copies it, or null when empty or not a valid pin.
     *
     * @return array{latitude: float, longitude: float}|null
     */
    public function mapPin(): ?array
    {
        if (! preg_match('/^\s*\(?\s*(-?\d{1,2}(?:\.\d+)?)\s*[,\s]\s*(-?\d{1,3}(?:\.\d+)?)\s*\)?\s*$/', $this->string('map_pin')->toString(), $matches)) {
            return null;
        }

        [$latitude, $longitude] = [(float) $matches[1], (float) $matches[2]];

        if (abs($latitude) > 90 || abs($longitude) > 180) {
            return null;
        }

        return ['latitude' => round($latitude, 7), 'longitude' => round($longitude, 7)];
    }

    /**
     * The contact details and map pin to save, keyed by setting. Lines of
     * the address keep their breaks; extra spaces are removed.
     *
     * @return array<string, mixed>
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
            SiteSetting::MapPin => $this->mapPin(),
            ...($this->has('social') ? [SiteSetting::SocialLinks => $this->validated('social')] : []),
        ];
    }
}

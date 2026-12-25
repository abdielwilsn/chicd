<?php

namespace App\Support;

use App\Models\SiteSetting;

/**
 * The wording of the website's designed pages: what administrators saved
 * under Page text, or else the original in config/site_pages.php.
 *
 * @phpstan-type Field array{label: string, type: string, hint?: string, max?: int, max_length?: int, fixed?: bool, item?: string, fields?: array<string, array{label: string, type: string}>, default: mixed}
 * @phpstan-type Page array{label: string, route: string, note?: string, sections: array<string, array<string, Field>>}
 */
class PageText
{
    /**
     * The flagship programmes' summaries, which several pages show.
     */
    public const string Programmes = 'programmes';

    /**
     * @return array<string, Page>
     */
    public static function pages(): array
    {
        return config('site_pages');
    }

    /**
     * A page's fields, keyed by name.
     *
     * @return array<string, Field>
     */
    public static function fields(string $page): array
    {
        return array_merge(...array_values(self::pages()[$page]['sections']));
    }

    /**
     * A page's wording, keyed by field.
     *
     * @return array<string, mixed>
     */
    public static function of(string $page): array
    {
        $original = array_map(fn (array $field): mixed => $field['default'], self::fields($page));
        $saved = SiteSetting::valueOf(self::settingKey($page), []);

        return is_array($saved) ? array_replace($original, array_intersect_key($saved, $original)) : $original;
    }

    /**
     * Whether an administrator has changed a page's wording.
     */
    public static function isChanged(string $page): bool
    {
        return SiteSetting::valueOf(self::settingKey($page)) !== null;
    }

    /**
     * Save a page's wording. Null returns it to the original.
     *
     * @param  array<string, mixed>|null  $text
     */
    public static function save(string $page, ?array $text): void
    {
        SiteSetting::store([self::settingKey($page) => $text]);
    }

    /**
     * The wording a public page needs: its own and the flagship programmes'.
     * Nothing for the staff portal.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function forRoute(?string $routeName): array
    {
        $text = [];

        foreach (self::pages() as $page => $details) {
            if ($details['route'] === $routeName && $page !== self::Programmes) {
                $text[$page] = self::of($page);
            }
        }

        return $text;
    }

    private static function settingKey(string $page): string
    {
        return 'page_text.'.$page;
    }
}

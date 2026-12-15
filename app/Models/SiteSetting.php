<?php

namespace App\Models;

use App\Enums\ThematicArea;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * A website setting administrators can change without a developer. Settings
 * not yet saved fall back to the defaults in config/chicd.php.
 *
 * @property int $id
 * @property string $key
 * @property mixed $value
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['key', 'value'])]
class SiteSetting extends Model
{
    /**
     * Whether the Leadership & Team page is shown to visitors.
     */
    public const string ShowTeamPage = 'show_team_page';

    /**
     * The public contact details, keyed by setting.
     *
     * @var array<string, string>
     */
    public const array ContactKeys = [
        'contact_address' => 'address',
        'contact_email' => 'email',
        'contact_phone' => 'phone',
    ];

    /**
     * The office entrance's map pin, as latitude and longitude.
     */
    public const string MapPin = 'map_pin';

    /**
     * Replacement photographs for the thematic areas, keyed by area, each
     * with its stored path and description.
     */
    public const string ThematicAreaImages = 'thematic_area_images';

    /**
     * The day of the following month by which reviewing officers submit a
     * month's timesheets.
     */
    public const string TimesheetSubmissionDay = 'timesheet_submission_day';

    /**
     * How many days before the deadline reviewing officers are reminded.
     */
    public const string TimesheetReminderDays = 'timesheet_reminder_days';

    private const string CacheKey = 'site-settings';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    /**
     * A setting's saved value, or the default when it has not been saved.
     */
    public static function valueOf(string $key, mixed $default = null): mixed
    {
        $saved = Cache::rememberForever(self::CacheKey, fn (): array => self::query()->pluck('value', 'key')->all());

        return array_key_exists($key, $saved) ? $saved[$key] : $default;
    }

    /**
     * Save settings, keyed by setting.
     *
     * @param  array<string, mixed>  $values
     */
    public static function store(array $values): void
    {
        foreach ($values as $key => $value) {
            self::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CacheKey);
    }

    /**
     * The public contact details. An empty saved value hides that detail.
     *
     * @return array{address: string|null, email: string|null, phone: string|null}
     */
    public static function contact(): array
    {
        $contact = [];

        foreach (self::ContactKeys as $key => $field) {
            $contact[$field] = self::valueOf($key, config("chicd.contact.{$field}")) ?: null;
        }

        return $contact;
    }

    /**
     * The office entrance's map pin, or null until one is set, when maps fall
     * back to the address.
     *
     * @return array{latitude: float, longitude: float}|null
     */
    public static function mapPin(): ?array
    {
        $pin = self::valueOf(self::MapPin, [
            'latitude' => config('chicd.map.latitude'),
            'longitude' => config('chicd.map.longitude'),
        ]);

        if (! is_array($pin) || ! is_numeric($pin['latitude'] ?? null) || ! is_numeric($pin['longitude'] ?? null)) {
            return null;
        }

        return ['latitude' => (float) $pin['latitude'], 'longitude' => (float) $pin['longitude']];
    }

    /**
     * The stored replacement photographs for the thematic areas, keyed by
     * area slug.
     *
     * @return array<string, array{path: string, alt: string}>
     */
    public static function storedThematicAreaImages(): array
    {
        $images = self::valueOf(self::ThematicAreaImages, []);

        return is_array($images) ? array_intersect_key($images, array_flip(array_column(ThematicArea::cases(), 'value'))) : [];
    }

    /**
     * The replacement photographs for the thematic areas as the website
     * shows them, keyed by area slug. Areas without one keep the original.
     *
     * @return array<string, array{src: string, alt: string}>
     */
    public static function thematicAreaImages(): array
    {
        return array_map(fn (array $image): array => [
            'src' => Storage::disk('public')->url($image['path']),
            'alt' => $image['alt'],
        ], self::storedThematicAreaImages());
    }

    /**
     * Whether visitors can see the Leadership & Team page. It stays hidden
     * until an administrator shows it.
     */
    public static function showsTeamPage(): bool
    {
        return (bool) self::valueOf(self::ShowTeamPage, false);
    }

    /**
     * The timesheet deadline and reminder settings.
     *
     * @return array{submissionDay: int, reminderDays: int}
     */
    public static function timesheetSchedule(): array
    {
        return [
            'submissionDay' => (int) self::valueOf(self::TimesheetSubmissionDay, 5),
            'reminderDays' => (int) self::valueOf(self::TimesheetReminderDays, 3),
        ];
    }

    /**
     * The date by which a month's timesheets are to be submitted: the set
     * day of the following month.
     */
    public static function timesheetDeadline(CarbonImmutable $month): CarbonImmutable
    {
        $following = $month->startOfMonth()->addMonthNoOverflow();

        return $following->setDay(min(self::timesheetSchedule()['submissionDay'], $following->daysInMonth));
    }
}

<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\OfficeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An approved work location with a circular geofence: a CHICD office, open
 * to everyone, or a location approved only for the staff assigned to it,
 * such as a field site. Office clock-ins are checked against the nearest
 * location the staff member may work at; clock-outs against the location
 * they clocked in at.
 *
 * @property int $id
 * @property string $name
 * @property string|null $address
 * @property float $latitude
 * @property float $longitude
 * @property int $geofence_radius_metres
 * @property bool $is_for_everyone
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'address', 'latitude', 'longitude', 'geofence_radius_metres', 'is_for_everyone'])]
class Office extends Model
{
    /** @use HasFactory<OfficeFactory> */
    use HasFactory;

    /**
     * Mean radius of the Earth, used by the haversine formula.
     */
    private const EARTH_RADIUS_METRES = 6_371_000;

    /**
     * Find the location closest to a point that a staff member may work at
     * (any location when no staff member is given), or null when there is
     * none.
     */
    public static function nearestTo(float $latitude, float $longitude, ?User $user = null): ?self
    {
        return static::query()
            ->when($user, fn (Builder $query) => $query->availableTo($user))
            ->get()
            ->sortBy(fn (self $office): float => $office->distanceInMetresTo($latitude, $longitude))
            ->first();
    }

    /**
     * Check a point against a location's geofence: the given location, or
     * else the nearest one the staff member may work at. A point with no
     * location to check against is outside.
     *
     * @return array{office_id: int|null, distance_metres: int|null, within_geofence: bool}
     */
    public static function checkGeofence(float $latitude, float $longitude, ?self $office = null, ?User $user = null): array
    {
        $office ??= static::nearestTo($latitude, $longitude, $user);

        if ($office === null) {
            return ['office_id' => null, 'distance_metres' => null, 'within_geofence' => false];
        }

        return [
            'office_id' => $office->id,
            'distance_metres' => (int) round($office->distanceInMetresTo($latitude, $longitude)),
            'within_geofence' => $office->geofenceContains($latitude, $longitude),
        ];
    }

    /**
     * Great-circle distance from the office to a point, in metres.
     */
    public function distanceInMetresTo(float $latitude, float $longitude): float
    {
        $latitudeDelta = deg2rad($latitude - $this->latitude);
        $longitudeDelta = deg2rad($longitude - $this->longitude);

        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($this->latitude)) * cos(deg2rad($latitude)) * sin($longitudeDelta / 2) ** 2;

        return self::EARTH_RADIUS_METRES * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Whether a point falls inside the office geofence.
     */
    public function geofenceContains(float $latitude, float $longitude): bool
    {
        return $this->distanceInMetresTo($latitude, $longitude) <= $this->geofence_radius_metres;
    }

    /**
     * Locations a staff member may clock in at: everyone's, and the ones
     * assigned to them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function availableTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('is_for_everyone', true)
            ->orWhereHas('assignedStaff', fn (Builder $query) => $query->whereKey($user->id)));
    }

    /**
     * The staff approved to work at a location that is not for everyone.
     *
     * @return BelongsToMany<User, $this>
     */
    public function assignedStaff(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * Office attendance records verified against this office.
     *
     * @return HasMany<OfficeAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(OfficeAttendance::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'geofence_radius_metres' => 'integer',
            'is_for_everyone' => 'boolean',
        ];
    }
}

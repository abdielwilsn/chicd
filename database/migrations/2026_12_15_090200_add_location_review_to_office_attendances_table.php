<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A clock-in or clock-out outside an approved location is flagged, and the
 * session counts towards attendance only once the staff member's supervisor
 * (or whoever reviews their timesheets) approves it.
 *
 * Flagged sessions in months whose timesheet was already approved were
 * counted under the earlier rules, so they are recorded as approved rather
 * than reopening those months. Flagged sessions in other months wait for
 * review.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('office_attendances', function (Blueprint $table) {
            $table->boolean('location_approved')->nullable()->after('clocked_out_within_geofence');
            $table->foreignId('location_reviewed_by')->nullable()->after('location_approved')->constrained('users')->nullOnDelete();
            $table->timestamp('location_reviewed_at')->nullable()->after('location_reviewed_by');
            $table->string('location_review_note', 500)->nullable()->after('location_reviewed_at');
        });

        $timezone = config('chicd.timezone');
        $lockedMonths = DB::table('timesheets')
            ->whereIn('status', ['approved', 'submitted', 'finalised'])
            ->get(['user_id', 'month'])
            ->map(fn (object $timesheet): string => $timesheet->user_id.'|'.substr((string) $timesheet->month, 0, 7))
            ->flip();

        DB::table('office_attendances')
            ->whereNotNull('clocked_out_at')
            ->where(fn ($query) => $query->where('clocked_in_within_geofence', false)->orWhere('clocked_out_within_geofence', false))
            ->orderBy('id')
            ->get(['id', 'user_id', 'clocked_in_at'])
            ->each(function (object $attendance) use ($timezone, $lockedMonths): void {
                $month = CarbonImmutable::parse($attendance->clocked_in_at, config('app.timezone'))->setTimezone($timezone)->format('Y-m');

                if ($lockedMonths->has($attendance->user_id.'|'.$month)) {
                    DB::table('office_attendances')->where('id', $attendance->id)->update([
                        'location_approved' => true,
                        'location_review_note' => 'Counted under the earlier rules: the month was already approved.',
                    ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('office_attendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_reviewed_by');
            $table->dropColumn(['location_approved', 'location_reviewed_at', 'location_review_note']);
        });
    }
};

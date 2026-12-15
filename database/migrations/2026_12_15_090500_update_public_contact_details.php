<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * CHICD's confirmed office address and public email address.
     *
     * @var array<string, string>
     */
    private const array Details = [
        'contact_address' => "3 Ernest Bassey Street, off Oron Road\nUyo, Akwa Ibom State\nNigeria",
        'contact_email' => 'support@chicd.org',
    ];

    /**
     * Run the migrations: show the confirmed contact details on the website,
     * replacing any saved earlier. Administrators can still change them
     * under Contact details.
     */
    public function up(): void
    {
        foreach (self::Details as $key => $value) {
            DB::table('site_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => json_encode($value), 'updated_at' => now(), 'created_at' => now()],
            );
        }

        Cache::forget('site-settings');
    }

    /**
     * Reverse the migrations: fall back to the configured contact details.
     */
    public function down(): void
    {
        DB::table('site_settings')->whereIn('key', array_keys(self::Details))->delete();

        Cache::forget('site-settings');
    }
};

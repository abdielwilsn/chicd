<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Super administrators become Chief Admins. The Owner, the level above, is
 * given with `php artisan staff:make-owner`.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('users')->where('role', 'super_admin')->update(['role' => 'chief_admin']);
    }

    /**
     * Reverse the migrations. Owners go back to being super administrators.
     */
    public function down(): void
    {
        DB::table('users')->whereIn('role', ['chief_admin', 'owner'])->update(['role' => 'super_admin']);
    }
};

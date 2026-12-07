<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Leave requests become requests of three kinds:
     * leave, absence and permission. Leave has a type ("Other" with its own
     * name); a permission request may cover part of a day. A request is with
     * one officer at a time until it is decided.
     */
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->string('category')->default('leave')->after('user_id');
            $table->string('type')->nullable()->change();
            $table->string('custom_type', 120)->nullable()->after('type');
            $table->string('starts_at_time', 5)->nullable()->after('ends_on');
            $table->string('ends_at_time', 5)->nullable()->after('starts_at_time');
            $table->foreignId('current_officer_id')->nullable()->after('status')->constrained('users')->nullOnDelete();

            $table->index(['current_officer_id', 'status']);
            $table->index(['category', 'status']);
        });
    }

    /**
     * Reverse the migrations. Absence and permission requests have no leave
     * type, so they are removed first.
     */
    public function down(): void
    {
        DB::table('leave_requests')->where('category', '!=', 'leave')->delete();

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropIndex(['category', 'status']);
            $table->dropIndex(['current_officer_id', 'status']);
            $table->dropConstrainedForeignId('current_officer_id');
            $table->dropColumn(['category', 'custom_type', 'starts_at_time', 'ends_at_time']);
        });
    }
};

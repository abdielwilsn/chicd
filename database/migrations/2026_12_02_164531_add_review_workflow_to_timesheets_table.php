<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: who reviews each staff member's timesheets, and
     * the steps of a timesheet's review after approval (returned for
     * correction, submitted, finalised). Timesheets already approved were
     * final, so they become Finalised.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('timesheet_reviewer_id')->nullable()->after('supervisor_id')->constrained('users')->nullOnDelete();
        });

        Schema::table('timesheets', function (Blueprint $table) {
            $table->text('return_note')->nullable()->after('status');
            $table->foreignId('returned_by')->nullable()->after('return_note')->constrained('users')->nullOnDelete();
            $table->timestamp('returned_at')->nullable()->after('returned_by');
            $table->foreignId('submitted_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable()->after('submitted_by');
            $table->foreignId('finalised_by')->nullable()->after('submitted_at')->constrained('users')->nullOnDelete();
            $table->timestamp('finalised_at')->nullable()->after('finalised_by');
            $table->index(['month', 'status']);
        });

        DB::table('timesheets')->where('status', 'approved')->update([
            'status' => 'finalised',
            'finalised_by' => DB::raw('approved_by'),
            'finalised_at' => DB::raw('approved_at'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('timesheets')->whereIn('status', ['submitted', 'finalised'])->update(['status' => 'approved']);
        DB::table('timesheets')->where('status', 'returned')->update(['status' => 'pending']);

        Schema::table('timesheets', function (Blueprint $table) {
            $table->dropIndex(['month', 'status']);
            $table->dropConstrainedForeignId('returned_by');
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropConstrainedForeignId('finalised_by');
            $table->dropColumn(['return_note', 'returned_at', 'submitted_at', 'finalised_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('timesheet_reviewer_id');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Everyone who was an admin before access levels
     * existed had full access, so they become super administrators.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('staff_number', 30)->nullable()->unique()->after('email');
            $table->foreignId('department_id')->nullable()->after('staff_number')->constrained()->nullOnDelete();
            $table->foreignId('line_manager_id')->nullable()->after('department_id')->constrained('users')->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->after('line_manager_id')->constrained('users')->nullOnDelete();
            $table->string('job_title')->nullable()->after('supervisor_id');
            $table->string('employment_type')->nullable()->after('job_title');
            $table->date('employment_started_on')->nullable()->after('employment_type');
            $table->json('permissions')->nullable()->after('role');
        });

        DB::table('users')->where('role', 'admin')->update(['role' => 'super_admin']);
    }

    /**
     * Reverse the migrations. Restricted and super administrators both go
     * back to the single admin level, which had full access.
     */
    public function down(): void
    {
        DB::table('users')->whereIn('role', ['admin', 'super_admin'])->update(['role' => 'admin']);

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropConstrainedForeignId('line_manager_id');
            $table->dropConstrainedForeignId('supervisor_id');
            $table->dropUnique(['staff_number']);
            $table->dropColumn(['staff_number', 'job_title', 'employment_type', 'employment_started_on', 'permissions']);
        });
    }
};

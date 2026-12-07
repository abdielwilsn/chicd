<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. A staff member's weekly hours are kept on their
     * account (empty means the organisation's hours); days that differ, such
     * as a changed shift, are kept as exceptions.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('work_schedule')->nullable()->after('employment_started_on');
        });

        Schema::create('work_schedule_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('starts_at', 5)->nullable();
            $table->string('ends_at', 5)->nullable();
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_schedule_exceptions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('work_schedule');
        });
    }
};

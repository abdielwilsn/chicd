<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. An approved work location is either for everyone
     * (an office) or only for the staff assigned to it, such as a field site
     * or another place of official duty.
     */
    public function up(): void
    {
        Schema::table('offices', function (Blueprint $table) {
            $table->boolean('is_for_everyone')->default(true)->after('geofence_radius_metres');
            $table->string('address')->nullable()->after('name');
        });

        Schema::create('office_user', function (Blueprint $table) {
            $table->foreignId('office_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['office_id', 'user_id']);
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('office_user');

        Schema::table('offices', function (Blueprint $table) {
            $table->dropColumn(['is_for_everyone', 'address']);
        });
    }
};

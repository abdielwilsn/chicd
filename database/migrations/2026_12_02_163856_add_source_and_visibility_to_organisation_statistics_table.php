<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: figures can be counted from website records and
     * hidden without being removed. The programmes figure counts itself
     * again, as it did before figures were editable.
     */
    public function up(): void
    {
        Schema::table('organisation_statistics', function (Blueprint $table) {
            $table->string('value', 20)->nullable()->change();
            $table->string('source', 30)->nullable()->after('value');
            $table->boolean('is_visible')->default(true)->after('sort_order');
        });

        DB::table('organisation_statistics')->where('unit', 'programmes')->update(['source' => 'programmes']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('organisation_statistics', function (Blueprint $table) {
            $table->dropColumn(['source', 'is_visible']);
        });
    }
};

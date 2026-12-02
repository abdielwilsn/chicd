<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: where a photograph or video is shown (under a
     * flagship or added programme, and whether also in the Media Gallery),
     * and whether it is published. Items already uploaded were live, so they
     * stay published.
     */
    public function up(): void
    {
        Schema::table('media_items', function (Blueprint $table) {
            $table->string('flagship_programme', 30)->nullable()->after('poster_path')->index();
            $table->foreignId('programme_id')->nullable()->after('flagship_programme')->constrained()->nullOnDelete();
            $table->boolean('show_in_gallery')->default(true)->after('programme_id');
            $table->boolean('is_cover')->default(false)->after('show_in_gallery');
            $table->timestamp('published_at')->nullable()->after('sort_order')->index();
        });

        DB::table('media_items')->update(['published_at' => DB::raw('created_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('media_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('programme_id');
            $table->dropIndex(['flagship_programme']);
            $table->dropIndex(['published_at']);
            $table->dropColumn(['flagship_programme', 'show_in_gallery', 'is_cover', 'published_at']);
        });
    }
};

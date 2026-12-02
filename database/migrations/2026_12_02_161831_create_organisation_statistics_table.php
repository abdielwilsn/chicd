<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: the "at a glance" figures on the home page, with
     * the figures the page showed before they could be edited.
     */
    public function up(): void
    {
        Schema::create('organisation_statistics', function (Blueprint $table) {
            $table->id();
            $table->string('value', 20);
            $table->string('unit', 40)->nullable();
            $table->string('label', 200);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();

        DB::table('organisation_statistics')->insert(collect([
            ['value' => '7', 'unit' => 'years', 'label' => 'Around seven years of community public health service before CHICD was registered'],
            ['value' => '2', 'unit' => 'states', 'label' => 'Akwa Ibom and Ekiti, where our founding experience was shaped'],
            ['value' => '5', 'unit' => 'areas', 'label' => 'Interconnected thematic areas across health and development'],
            ['value' => '2', 'unit' => 'programmes', 'label' => 'Show Up Ready to Learn (SURL) and the Safe Housing Programme'],
        ])->map(fn (array $statistic, int $index): array => [
            ...$statistic,
            'sort_order' => $index + 1,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all());
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organisation_statistics');
    }
};

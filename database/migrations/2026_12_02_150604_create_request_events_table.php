<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Every step, recommendation, comment and reply on a
     * request, with who may see it. Comments addressed to particular people
     * keep them as recipients.
     */
    public function up(): void
    {
        Schema::create('request_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('request_events')->cascadeOnDelete();
            $table->string('action');
            $table->text('body')->nullable();
            $table->foreignId('forwarded_to_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('visibility');
            $table->boolean('allows_replies')->default(false);
            $table->boolean('response_required')->default(false);
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['leave_request_id', 'created_at']);
        });

        Schema::create('request_event_recipients', function (Blueprint $table) {
            $table->foreignId('request_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->primary(['request_event_id', 'user_id']);
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('request_event_recipients');
        Schema::dropIfExists('request_events');
    }
};

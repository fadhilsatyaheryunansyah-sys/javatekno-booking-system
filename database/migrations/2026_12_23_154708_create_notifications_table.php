<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('destination');
            $table->string('type');
            $table->string('template')->nullable();
            $table->text('body');
            $table->string('status')->default('queued');
            $table->string('provider_message_id')->nullable();
            $table->text('failure')->nullable();
            $table->unsignedTinyInteger('attempt_count')->default(0);
            $table->timestampTz('sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};

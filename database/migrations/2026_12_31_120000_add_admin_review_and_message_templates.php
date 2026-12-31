<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('admin_decision', 10)->nullable();
            $table->timestampTz('admin_decided_at')->nullable();
            $table->string('admin_note')->nullable();
        });
        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40)->unique();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_templates');
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['admin_decision', 'admin_decided_at', 'admin_note']);
        });
    }
};

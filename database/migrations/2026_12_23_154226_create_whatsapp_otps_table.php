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
        Schema::create('whatsapp_otps', function (Blueprint $table) {
            $table->id();
            $table->string('whatsapp_number');
            $table->string('code_hash');
            $table->timestampTz('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestampTz('consumed_at')->nullable();
            $table->timestamps();

            $table->index(['whatsapp_number', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_otps');
    }
};

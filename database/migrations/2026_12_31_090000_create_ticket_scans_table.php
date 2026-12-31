<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('result', 20);
            $table->string('message');
            $table->timestampsTz();
            $table->index(['created_at', 'result']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_scans');
    }
};

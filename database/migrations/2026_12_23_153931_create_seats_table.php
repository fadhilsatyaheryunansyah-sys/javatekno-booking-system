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
        Schema::create('seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seat_layout_template_id')->constrained()->cascadeOnDelete();
            $table->string('seat_code');
            $table->unsignedSmallInteger('row')->nullable();
            $table->unsignedSmallInteger('column')->nullable();
            $table->string('position')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['seat_layout_template_id', 'seat_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seats');
    }
};

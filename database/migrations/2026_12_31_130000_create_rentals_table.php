<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', fn (Blueprint $table) => $table->unsignedInteger('rental_price_per_day')->nullable());
        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('whatsapp_number', 20);
            $table->text('id_number');
            $table->text('license_number');
            $table->string('email')->nullable();
            $table->string('delivery_address')->nullable();
            $table->timestampTz('start_at');
            $table->timestampTz('end_at');
            $table->unsignedInteger('days');
            $table->unsignedBigInteger('total');
            $table->string('status', 25)->default('pending_payment');
            $table->timestampTz('expires_at')->nullable();
            $table->string('order_id')->nullable();
            $table->string('payment_url', 500)->nullable();
            $table->string('proof_path')->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->string('admin_note')->nullable();
            $table->timestamps();
            $table->index(['vehicle_id', 'status', 'start_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rentals');
        Schema::table('vehicles', fn (Blueprint $table) => $table->dropColumn('rental_price_per_day'));
    }
};

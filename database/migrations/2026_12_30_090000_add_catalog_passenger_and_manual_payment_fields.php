<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->text('id_number')->nullable();
            $table->string('contact_email')->nullable();
            $table->text('notes')->nullable();
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('photo_path')->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('proof_path')->nullable();
            $table->timestampTz('proof_uploaded_at')->nullable();
            $table->string('rejection_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn(['proof_path', 'proof_uploaded_at', 'rejection_reason']));
        Schema::table('vehicles', fn (Blueprint $table) => $table->dropColumn('photo_path'));
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['id_number', 'contact_email', 'notes']));
    }
};

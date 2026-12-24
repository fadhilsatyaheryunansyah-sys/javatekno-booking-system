<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('schedule_vehicle_id')->nullable()->after('schedule_id')->constrained('schedule_vehicles')->nullOnDelete();
            $table->string('pickup_address')->nullable()->after('pickup_point_id');
            $table->decimal('pickup_latitude', 10, 7)->nullable()->after('pickup_address');
            $table->decimal('pickup_longitude', 10, 7)->nullable()->after('pickup_latitude');
            $table->string('dropoff_address')->nullable()->after('pickup_longitude');
            $table->decimal('dropoff_latitude', 10, 7)->nullable()->after('dropoff_address');
            $table->decimal('dropoff_longitude', 10, 7)->nullable()->after('dropoff_latitude');
            $table->unsignedBigInteger('dp_amount')->nullable()->after('total_amount');
            $table->timestampTz('dp_due_at')->nullable()->after('payment_expires_at');
            $table->string('attendance_status')->default('not_checked_in')->after('cancelled_at');
        });

        Schema::table('seat_holds', function (Blueprint $table) {
            $table->foreignId('schedule_vehicle_id')->nullable()->after('schedule_id')->constrained('schedule_vehicles')->nullOnDelete();
        });

        Schema::table('booking_seats', function (Blueprint $table) {
            $table->foreignId('schedule_vehicle_id')->nullable()->after('schedule_id')->constrained('schedule_vehicles')->nullOnDelete();
            $table->timestampTz('expires_at')->nullable()->after('status');
        });

        Schema::table('whatsapp_otps', function (Blueprint $table) {
            $table->timestampTz('verified_at')->nullable()->after('consumed_at');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_otps', fn (Blueprint $table) => $table->dropColumn('verified_at'));
        Schema::table('booking_seats', function (Blueprint $table) {
            $table->dropConstrainedForeignId('schedule_vehicle_id');
            $table->dropColumn('expires_at');
        });
        Schema::table('seat_holds', fn (Blueprint $table) => $table->dropConstrainedForeignId('schedule_vehicle_id'));
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('schedule_vehicle_id');
            $table->dropColumn([
                'pickup_address', 'pickup_latitude', 'pickup_longitude',
                'dropoff_address', 'dropoff_latitude', 'dropoff_longitude',
                'dp_amount', 'dp_due_at', 'attendance_status',
            ]);
        });
    }
};

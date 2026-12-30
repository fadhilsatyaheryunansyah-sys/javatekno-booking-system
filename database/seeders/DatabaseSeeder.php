<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\PickupPoint;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\Seat;
use App\Models\SeatLayoutTemplate;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Data demo tidak boleh dijalankan pada environment production.');
        }

        $email = env('SUPER_ADMIN_EMAIL', 'admin@javatekno.local');
        $password = env('SUPER_ADMIN_PASSWORD', 'ChangeMe-123!');

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Javatekno Super Admin',
                'password' => bcrypt($password),
                'is_super_admin' => true,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $facility = Facility::firstOrCreate(['name' => 'AC']);
        $layout = SeatLayoutTemplate::firstOrCreate(
            ['name' => 'Travel 12 Kursi'],
            [
                'capacity' => 12,
                'layout_definition' => ['columns' => 4, 'rows' => 3],
            ]
        );

        for ($index = 1; $index <= 12; $index++) {
            Seat::firstOrCreate(
                ['seat_layout_template_id' => $layout->id, 'seat_code' => 'S'.$index],
                [
                    'row' => (int) ceil($index / 4),
                    'column' => (($index - 1) % 4) + 1,
                    'position' => 'regular',
                    'active' => true,
                ]
            );
        }

        $vehicleType = VehicleType::firstOrCreate(
            ['name' => 'Travel Executive'],
            [
                'description' => 'Travel dengan kursi reclining',
                'service_type' => 'travel',
                'active' => true,
            ]
        );

        $vehicle = Vehicle::updateOrCreate(
            ['registration_number' => 'D 2026 JV'],
            [
                'vehicle_type_id' => $vehicleType->id,
                'seat_layout_template_id' => $layout->id,
                'name' => 'Javatekno Travel 01',
                'capacity' => 12,
                'status' => 'available',
                'description' => 'Unit demo untuk pengujian aplikasi',
            ]
        );
        $vehicle->facilities()->syncWithoutDetaching([$facility->id]);

        $route = Route::firstOrCreate(
            ['origin' => 'Bandung', 'destination' => 'Jakarta', 'service_type' => 'travel'],
            [
                'name' => 'Bandung - Jakarta',
                'estimated_duration_minutes' => 180,
                'distance_km' => 150,
                'active' => true,
            ]
        );

        PickupPoint::firstOrCreate(
            ['route_id' => $route->id, 'name' => 'Terminal Ledeng'],
            [
                'latitude' => -6.8660670,
                'longitude' => 107.5935200,
                'address' => 'Jl. Dr. Setiabudi, Bandung',
                'active' => true,
            ]
        );

        Tariff::updateOrCreate(
            [
                'route_id' => $route->id,
                'vehicle_type_id' => $vehicleType->id,
                'valid_from' => now()->subDay()->toDateString(),
            ],
            [
                'price_per_seat' => 100000,
                'valid_until' => null,
            ]
        );

        // Jadwal 14 hari ke depan agar demo tidak kehabisan jadwal.
        for ($day = 0; $day < 14; $day++) {
            foreach ([8, 14, 20] as $hour) {
                $departure = now('Asia/Jakarta')->startOfDay()->addDays($day)->setTime($hour, 0)->setTimezone(config('app.timezone'));
                if ($departure->isPast()) {
                    continue;
                }
                $schedule = Schedule::firstOrCreate(
                    ['route_id' => $route->id, 'departure_at' => $departure],
                    ['estimated_duration_minutes' => 180, 'status' => 'scheduled']
                );
                $schedule->vehicles()->syncWithoutDetaching([$vehicle->id]);
            }
        }
    }
}

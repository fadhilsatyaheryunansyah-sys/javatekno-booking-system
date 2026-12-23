<?php

namespace Database\Seeders;

use App\Models\User;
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
    }
}

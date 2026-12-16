<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Runs on every production start (see Dockerfile). Safe to repeat:
 * - adds any missing provinces;
 * - creates the first admin from ADMIN_EMAIL / ADMIN_PASSWORD only when no admin
 *   exists yet. It never changes an existing admin's password.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CitySeeder::class);

        if (User::where('role', 'admin')->exists()) {
            return;
        }

        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (!$email || !$password || strlen($password) < 10) {
            $this->command?->warn('No admin created: set ADMIN_EMAIL and ADMIN_PASSWORD (10+ characters).');
            return;
        }

        User::create([
            'name' => 'Admin',
            'email' => $email,
            'phone' => env('ADMIN_PHONE', '+855 00 000 000'),
            'password' => Hash::make($password),
            'role' => 'admin',
            'is_verified' => true,
        ]);

        $this->command?->info("Admin account created for {$email}.");
    }
}

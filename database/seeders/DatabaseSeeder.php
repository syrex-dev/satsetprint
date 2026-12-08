<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = env('ADMIN_EMAIL', 'admin@satsetprint.local');
        $adminPassword = env('ADMIN_PASSWORD', 'satset12345');

        User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Owner Sat Set Print',
                'password' => Hash::make($adminPassword),
                'email_verified_at' => now(),
            ]
        );

        Setting::current();
        $this->call([
            PrintTariffSeeder::class,
            PrintOptionSeeder::class,
        ]);
    }
}

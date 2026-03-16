<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin user
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@lume.app',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'liquid_balance' => 50000.00,
            'currency' => 'USD',
            'notification_preferences' => [
                'email' => true,
                'push' => true,
                'weekly_summary' => true,
            ],
        ]);

        $this->command->info('✅ Admin user seeded successfully!');
        $this->command->info('📧 Admin credentials: admin@lume.app / password');
    }
}

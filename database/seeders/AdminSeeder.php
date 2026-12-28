<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates an admin login when ADMIN_EMAIL and ADMIN_PASSWORD are set in .env.
 * Otherwise, register normally and run: php artisan app:make-admin you@example.com
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD not set; no admin user created.');

            return;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = $user->name ?: 'Admin';
        $user->password = $password;
        $user->email_verified_at = $user->email_verified_at ?: now();
        $user->is_admin = true;
        $user->save();
    }
}

<?php

namespace Modules\Auth\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * The single admin account (FR-ADM-001). Email and password come from
 * ADMIN_EMAIL / ADMIN_PASSWORD (config/app.php); change them before go-live.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('app.admin.email');

        // Already there (every later deploy/seed run): nothing to create, so no password is needed.
        if (User::query()->where('email', $email)->exists()) {
            return;
        }

        $password = (string) config('app.admin.password');

        if (app()->isProduction()) {
            // A live site must never get a guessable first login.
            if (strlen($password) < 10 || in_array(strtolower($password), ['password', 'change-me', 'changeme'], true)) {
                throw new RuntimeException('Set ADMIN_EMAIL and a strong ADMIN_PASSWORD (10+ characters) in .env, then run this again.');
            }
        } elseif ($password === '') {
            $password = 'password'; // local development only
        }

        User::query()->create(['email' => $email, 'name' => 'Admin', 'password' => $password]);
    }
}

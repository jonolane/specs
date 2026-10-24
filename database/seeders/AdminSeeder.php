<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Grants the admin flag to the accounts listed in config('specs.admin_emails'). Safe to re-run — it
 * only flips existing users and reports who was (and wasn't yet) found. Run after a user has signed up:
 *   php artisan db:seed --class=AdminSeeder --force
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $emails = config('specs.admin_emails', []);

        foreach ($emails as $email) {
            // Query-builder update bypasses mass-assignment guarding (is_admin is not fillable by design).
            $updated = User::where('email', $email)->update(['is_admin' => true]);

            $this->command?->line($updated
                ? "  ✓ Granted admin to {$email}"
                : "  — No account yet for {$email} (sign up first, then re-run)");
        }
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hosts without CLI (Wasmer Edge) cannot run `php artisan migrate`, which
 * left fresh deployments with no tables: the login page rendered, but
 * signing in 500'd on the missing `users` table.
 *
 * When AUTO_SETUP=true (config/deploy.php `auto_setup`), the first web
 * request in each process applies pending migrations and, only if no user
 * exists yet and both SEED_* passwords are configured, seeds the initial
 * secretary/captain accounts. Migrations and the empty-users guard make
 * repeat requests and later deploys no-ops, so it is safe to leave enabled;
 * turn it off once the accounts exist. Disabled by default everywhere else.
 */
class EnsureDatabaseBootstrapped
{
    private static bool $attempted = false;

    public function handle(Request $request, Closure $next): Response
    {
        if (! self::$attempted && config('deploy.auto_setup')) {
            self::$attempted = true;

            try {
                Artisan::call('migrate', ['--force' => true]);
                $this->seedInitialAccountsOnce();
            } catch (\Throwable $e) {
                // e.g. database not reachable yet, or a concurrent instance
                // is migrating right now: retry on the next request and
                // surface the failure in the server (Wasmer) logs.
                self::$attempted = false;
                error_log('[barangay-ims] AUTO_SETUP failed: '.$e->getMessage());
            }
        }

        return $next($request);
    }

    private function seedInitialAccountsOnce(): void
    {
        if (! Schema::hasTable('users') || User::query()->exists()) {
            return;
        }

        $secretaryPassword = $this->seedPassword('secretary', 'SEED_SECRETARY_PASSWORD');
        $captainPassword = $this->seedPassword('captain', 'SEED_CAPTAIN_PASSWORD');

        if ($secretaryPassword === '' || $captainPassword === '') {
            error_log('[barangay-ims] AUTO_SETUP: users table is empty but SEED_*_PASSWORD values are not set; skipping seed.');
            return;
        }

        config([
            'seeding.passwords.secretary' => $secretaryPassword,
            'seeding.passwords.captain' => $captainPassword,
        ]);

        Artisan::call('db:seed', ['--force' => true]);
    }

    private function seedPassword(string $which, string $envKey): string
    {
        $value = config("seeding.passwords.{$which}");

        if (is_string($value) && $value !== '') {
            return $value;
        }

        // Dashboard variables may exist only in the process environment
        // (web SAPI / cached config), bypassing config/seeding.php's env().
        $processEnv = getenv($envKey);

        if (is_string($processEnv) && $processEnv !== '') {
            Env::getRepository()->set($envKey, $processEnv);
            return $processEnv;
        }

        return '';
    }
}

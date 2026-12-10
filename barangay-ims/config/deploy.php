<?php

return [
    // Shared-host deployment helpers (see README, "Shared hosts without CLI"). Hosts like
    // InfinityFree have no SSH, no Composer, and no cron, so schema changes are
    // applied through the temporary setup script and the scheduler is triggered
    // by an external cron service. Both entry points are disabled unless their
    // token is set, and tokens are read through config so `config:cache` does
    // not turn them into null values (env() returns null once the configuration
    // is cached).

    // Token guarded setup script: copy deploy/infinityfree-setup.php into
    // public/, then open /setup.php?token=<SETUP_TOKEN>. Delete the script
    // immediately after use.
    'setup_token' => env('SETUP_TOKEN'),

    // Token guarded scheduler trigger: GET /scheduler/run?token=<SCHEDULER_TOKEN>
    // runs `php artisan schedule:run`. Point an external cron service (for
    // example cron-job.org) at it every minute. Leave SCHEDULER_TOKEN empty to
    // keep the endpoint permanently disabled.
    'scheduler_token' => env('SCHEDULER_TOKEN'),

    // First-request auto-setup for hosts without CLI (Wasmer Edge): when
    // true, EnsureDatabaseBootstrapped runs pending migrations and seeds the
    // initial accounts only if no user exists yet. Set true for the first
    // Wasmer deploy, then false once you can sign in. Leave false elsewhere.
    'auto_setup' => env('AUTO_SETUP', false),
];

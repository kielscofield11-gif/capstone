<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the 'client' role (resident self-service accounts) and a nullable
 * link from users to the residents record the account claims. Client accounts
 * stay inactive until a secretary links them to a resident and activates them.
 *
 * Historical migrations are left untouched on purpose: this one widens the
 * role column on databases that already ran them.
 */
return new class extends Migration
{
    /**
     * The PRAGMA that guards the SQLite table rebuild below is a no-op inside a
     * transaction, so this migration must run outside one.
     *
     * @var bool
     */
    public $withinTransaction = false;

    public function up(): void
    {
        // Step 1: add the link column as a plain nullable column so the SQLite
        // table rebuild below can copy it. Constraints are added afterwards.
        if (! Schema::hasColumn('users', 'resident_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('resident_id')->nullable();
            });
        }

        if (DB::getDriverName() === 'sqlite') {
            $this->rebuildUsersTable(['secretary', 'captain', 'client'], 'secretary', true);
        } else {
            DB::statement("ALTER TABLE users MODIFY role ENUM('secretary', 'captain', 'client') NOT NULL DEFAULT 'secretary'");
            DB::statement('ALTER TABLE users ADD UNIQUE KEY users_resident_id_unique (resident_id)');
            DB::statement('ALTER TABLE users ADD CONSTRAINT users_resident_id_foreign FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE SET NULL');
        }
    }

    public function down(): void
    {
        // Client accounts cannot survive a narrowed role enum.
        DB::table('users')->where('role', 'client')->delete();

        if (DB::getDriverName() === 'sqlite') {
            $this->rebuildUsersTable(['secretary', 'captain'], 'secretary', false);

            return;
        }

        DB::statement('ALTER TABLE users DROP FOREIGN KEY users_resident_id_foreign');
        DB::statement('ALTER TABLE users DROP INDEX users_resident_id_unique');
        DB::statement("ALTER TABLE users MODIFY role ENUM('secretary', 'captain') NOT NULL DEFAULT 'secretary'");

        if (Schema::hasColumn('users', 'resident_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('resident_id');
            });
        }
    }

    /**
     * SQLite renders enum columns as `varchar check (...)`, and a check
     * constraint cannot be altered in place, so the table is rebuilt with the
     * widened set. Foreign keys must be off while the old table is dropped.
     */
    private function rebuildUsersTable(array $allowed, string $default, bool $withResidentLink): void
    {
        $allowedList = "'".implode("', '", $allowed)."'";
        $residentColumn = $withResidentLink
            ? ', "resident_id" integer null references "residents"("id") on delete set null unique'
            : '';
        $residentSelect = $withResidentLink ? ', "resident_id"' : '';

        DB::statement('PRAGMA foreign_keys = OFF');

        try {
            DB::statement('DROP TABLE IF EXISTS users_role_migration');

            DB::statement(
                'CREATE TABLE users_role_migration (
                    "id" integer primary key autoincrement not null,
                    "name" varchar not null,
                    "email" varchar not null unique,
                    "email_verified_at" datetime null,
                    "password" varchar not null,
                    "role" varchar check ("role" in ('.$allowedList.')) not null default \''.$default.'\',
                    "is_active" tinyint(1) not null default (\'1\'),
                    "remember_token" varchar null,
                    "created_at" datetime null,
                    "updated_at" datetime null'
                    .$residentColumn.
                ')'
            );

            DB::statement(
                'INSERT INTO users_role_migration
                    ("id", "name", "email", "email_verified_at", "password", "role", "is_active", "remember_token", "created_at", "updated_at"'.$residentSelect.')
                 SELECT "id", "name", "email", "email_verified_at", "password", "role", "is_active", "remember_token", "created_at", "updated_at"'.$residentSelect.'
                 FROM users
                 WHERE "role" IN ('.$allowedList.')'
            );

            DB::statement('DROP TABLE users');
            DB::statement('ALTER TABLE users_role_migration RENAME TO users');
        } finally {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }
};

<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The barangay IMS keeps two staff roles: secretary and captain. The admin,
 * staff and kagawad roles are removed here, along with any account still using
 * them. Capabilities that used to be admin-only (user management, audit logs,
 * document templates, document type maintenance, record deletion) now belong
 * to the secretary — see the policies and routes for the new assignments.
 *
 * Historical migrations are left untouched on purpose: this one narrows the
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
        // Drop accounts first: a narrowed enum rejects rows it can no longer
        // represent (MySQL would coerce them to an empty string).
        DB::table('users')->whereNotIn('role', [User::ROLE_SECRETARY, User::ROLE_CAPTAIN])->delete();

        if (DB::getDriverName() === 'sqlite') {
            $this->rebuildUsersTable(['secretary', 'captain'], 'secretary');

            return;
        }

        DB::statement("ALTER TABLE users MODIFY role ENUM('secretary', 'captain') NOT NULL DEFAULT 'secretary'");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->rebuildUsersTable(['admin', 'secretary', 'captain', 'kagawad', 'staff'], 'staff');

            return;
        }

        DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'secretary', 'captain', 'kagawad', 'staff') NOT NULL DEFAULT 'staff'");
    }

    /**
     * SQLite renders enum columns as `varchar check (...)`, and a check
     * constraint cannot be altered in place, so the table is rebuilt with the
     * narrowed set. Foreign keys must be off while the old table is dropped;
     * every reference to users is nullOnDelete, so nothing is orphaned.
     */
    private function rebuildUsersTable(array $allowed, string $default): void
    {
        $allowedList = "'".implode("', '", $allowed)."'";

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
                    "updated_at" datetime null
                )'
            );

            DB::statement(
                'INSERT INTO users_role_migration
                    ("id", "name", "email", "email_verified_at", "password", "role", "is_active", "remember_token", "created_at", "updated_at")
                 SELECT "id", "name", "email", "email_verified_at", "password", "role", "is_active", "remember_token", "created_at", "updated_at"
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
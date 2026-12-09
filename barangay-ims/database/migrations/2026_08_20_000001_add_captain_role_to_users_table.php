<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The SQLite rebuild in down() toggles PRAGMA foreign_keys, which is a
     * no-op inside a transaction, so this migration must run outside one.
     *
     * @var bool
     */
    public $withinTransaction = false;

    public function up(): void
    {
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'role')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'secretary', 'captain', 'kagawad', 'staff') NOT NULL DEFAULT 'staff'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['admin', 'secretary', 'captain', 'kagawad', 'staff'])
                    ->default('staff')
                    ->change();
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'role')) {
            return;
        }

        // Reassign captain accounts to secretary instead of throwing: a
        // mid-rollback failure here leaves later migrations already rolled
        // back and the database half-migrated. Secretary is the closest
        // surviving role from the pre-captain enum.
        DB::table('users')->where('role', 'captain')->update(['role' => 'secretary']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'secretary', 'kagawad', 'staff') NOT NULL DEFAULT 'staff'");
        } else {
            $this->rebuildUsersTableWithoutCaptain();
        }
    }

    /**
     * SQLite enum changes go through Schema::change(), which fails with
     * "object name reserved for internal use: sqlite_autoindex_users_1"
     * once the users table has been through the rebuild in
     * 2026_12_03_000001. Rebuild the table instead, deriving the new
     * definition from the existing one with 'captain' removed from the
     * role check constraint (any other columns are preserved as-is).
     */
    private function rebuildUsersTableWithoutCaptain(): void
    {
        $row = DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'users'");

        if (! $row || ! $row->sql) {
            throw new RuntimeException('Could not read the users table definition for rollback.');
        }

        $sql = preg_replace(
            '/CREATE TABLE (?:IF NOT EXISTS )?"?users"?/i',
            'CREATE TABLE "users_role_migration"',
            $row->sql,
            1
        );
        $sql = preg_replace(
            '/check\s*\(\s*"?role"?\s+in\s*\([^)]*\)\s*\)/i',
            "check (\"role\" in ('admin', 'secretary', 'kagawad', 'staff'))",
            $sql,
            1
        );

        if (! is_string($sql) || str_contains($sql, "'captain'")) {
            throw new RuntimeException('Could not remove the captain role from the users table definition.');
        }

        $columns = implode(', ', array_map(fn ($column) => '"'.$column.'"', Schema::getColumnListing('users')));

        // Standalone indexes (autoindexes from inline UNIQUE columns are
        // recreated by the CREATE TABLE itself and have no SQL to replay).
        $indexSql = DB::select("SELECT sql FROM sqlite_master WHERE type = 'index' AND tbl_name = 'users' AND sql IS NOT NULL");

        DB::statement('PRAGMA foreign_keys = OFF');

        try {
            DB::statement('DROP TABLE IF EXISTS users_role_migration');
            DB::statement($sql);
            DB::statement("INSERT INTO users_role_migration ({$columns}) SELECT {$columns} FROM users");
            DB::statement('DROP TABLE users');
            DB::statement('ALTER TABLE users_role_migration RENAME TO users');

            foreach ($indexSql as $index) {
                DB::statement($index->sql);
            }
        } finally {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }
};

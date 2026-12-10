<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Self-registration now requires the important resident fields that are
 * printed on official documents and used to verify/link the account
 * (birthplace, nationality, occupation, height, weight) — the same fields
 * required on the staff resident form. Columns stay nullable at the
 * database level so applications submitted before this change remain
 * valid; the requirement is enforced by validation for new submissions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_profiles', function (Blueprint $table) {
            $table->string('birthplace')->nullable()->after('birth_date');
            $table->string('nationality')->nullable()->after('civil_status');
            $table->string('occupation')->nullable()->after('nationality');
            $table->string('height')->nullable()->after('occupation');
            $table->string('weight')->nullable()->after('height');
        });
    }

    public function down(): void
    {
        Schema::table('client_profiles', function (Blueprint $table) {
            $table->dropColumn(['birthplace', 'nationality', 'occupation', 'height', 'weight']);
        });
    }
};

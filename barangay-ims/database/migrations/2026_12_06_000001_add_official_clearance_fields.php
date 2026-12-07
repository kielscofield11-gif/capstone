<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->string('height', 20)->nullable()->after('blood_type');
            $table->string('weight', 20)->nullable()->after('height');
        });

        Schema::table('document_requests', function (Blueprint $table) {
            $table->string('community_tax_no', 100)->nullable()->after('purpose');
            $table->decimal('community_tax_amount', 10, 2)->nullable()->after('community_tax_no');
            $table->date('valid_until')->nullable()->after('community_tax_amount');
        });
    }

    public function down(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->dropColumn(['height', 'weight']);
        });

        Schema::table('document_requests', function (Blueprint $table) {
            $table->dropColumn(['community_tax_no', 'community_tax_amount', 'valid_until']);
        });
    }
};
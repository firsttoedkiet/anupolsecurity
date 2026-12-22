<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('invoice_new') && !Schema::hasColumn('invoice_new', 'confirmed_headcount')) {
            Schema::table('invoice_new', function (Blueprint $table) {
                if (Schema::hasColumn('invoice_new', 'security_employment_contract_id')) {
                    $table->unsignedInteger('confirmed_headcount')->nullable()->after('security_employment_contract_id');
                } else {
                    $table->unsignedInteger('confirmed_headcount')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('invoice_new') && Schema::hasColumn('invoice_new', 'confirmed_headcount')) {
            Schema::table('invoice_new', function (Blueprint $table) {
                $table->dropColumn('confirmed_headcount');
            });
        }
    }
};

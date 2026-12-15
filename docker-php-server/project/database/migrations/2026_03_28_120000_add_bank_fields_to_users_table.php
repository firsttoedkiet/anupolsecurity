<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'bank_account_number')) {
                $table->string('bank_account_number', 32)->nullable()->after('phone_number');
            }
            if (! Schema::hasColumn('users', 'bank_account_holder')) {
                $table->string('bank_account_holder', 191)->nullable()->after('bank_account_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'bank_account_holder')) {
                $table->dropColumn('bank_account_holder');
            }
            if (Schema::hasColumn('users', 'bank_account_number')) {
                $table->dropColumn('bank_account_number');
            }
        });
    }
};

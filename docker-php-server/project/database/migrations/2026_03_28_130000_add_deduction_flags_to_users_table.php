<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $after = Schema::hasColumn('users', 'bank_account_holder') ? 'bank_account_holder' : 'phone_number';
            if (! Schema::hasColumn('users', 'deduct_social_security')) {
                $table->boolean('deduct_social_security')->default(false)->after($after);
            }
            if (! Schema::hasColumn('users', 'deduct_withholding_tax')) {
                $table->boolean('deduct_withholding_tax')->default(false)->after('deduct_social_security');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'deduct_withholding_tax')) {
                $table->dropColumn('deduct_withholding_tax');
            }
            if (Schema::hasColumn('users', 'deduct_social_security')) {
                $table->dropColumn('deduct_social_security');
            }
        });
    }
};

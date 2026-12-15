<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('guards', function (Blueprint $table) {
            $table->boolean('deduct_social_security')->default(false)->after('tax_id');
            $table->boolean('deduct_withholding_tax')->default(false)->after('deduct_social_security');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guards', function (Blueprint $table) {
            $table->dropColumn(['deduct_social_security', 'deduct_withholding_tax']);
        });
    }
};

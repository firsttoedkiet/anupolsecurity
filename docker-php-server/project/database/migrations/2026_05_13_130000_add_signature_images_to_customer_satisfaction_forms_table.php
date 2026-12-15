<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_satisfaction_forms', function (Blueprint $table) {
            $table->string('customer_signature_image', 512)->nullable()->after('staff_signature_name');
            $table->string('staff_signature_image', 512)->nullable()->after('customer_signature_image');
        });
    }

    public function down(): void
    {
        Schema::table('customer_satisfaction_forms', function (Blueprint $table) {
            $table->dropColumn(['customer_signature_image', 'staff_signature_image']);
        });
    }
};

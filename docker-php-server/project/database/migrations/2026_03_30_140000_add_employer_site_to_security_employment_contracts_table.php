<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('security_employment_contracts', function (Blueprint $table) {
            $table->unsignedBigInteger('employer_client_location_id')->nullable()->after('employer_address');
            $table->unsignedSmallInteger('employer_sub_site_index')->nullable()->after('employer_client_location_id');
        });
    }

    public function down(): void
    {
        Schema::table('security_employment_contracts', function (Blueprint $table) {
            $table->dropColumn(['employer_client_location_id', 'employer_sub_site_index']);
        });
    }
};

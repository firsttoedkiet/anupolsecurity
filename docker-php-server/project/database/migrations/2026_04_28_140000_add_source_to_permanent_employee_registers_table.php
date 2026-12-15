<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permanent_employee_registers', function (Blueprint $table) {
            $table->string('source_type', 16)->nullable()->after('parent_id')->index();
            $table->unsignedBigInteger('parameter_zone_id')->nullable()->after('source_type')->index();
            $table->unsignedBigInteger('client_user_id')->nullable()->after('parameter_zone_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('permanent_employee_registers', function (Blueprint $table) {
            $table->dropColumn(['source_type', 'parameter_zone_id', 'client_user_id']);
        });
    }
};

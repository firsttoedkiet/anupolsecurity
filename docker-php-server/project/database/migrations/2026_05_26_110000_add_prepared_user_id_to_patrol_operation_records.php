<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patrol_operation_records', function (Blueprint $table) {
            $table->unsignedBigInteger('prepared_user_id')->nullable()->after('period_year_be')->index();
        });
    }

    public function down(): void
    {
        Schema::table('patrol_operation_records', function (Blueprint $table) {
            $table->dropColumn('prepared_user_id');
        });
    }
};

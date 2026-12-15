<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patrol_work_visits', function (Blueprint $table) {
            $table->unsignedBigInteger('generate_payroll')->default(0)->index()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('patrol_work_visits', function (Blueprint $table) {
            $table->dropColumn('generate_payroll');
        });
    }
};

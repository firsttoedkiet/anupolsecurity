<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * เพิ่มคอลัมน์รูปภาพแนบการตรวจจุด
     */
    public function up(): void
    {
        Schema::table('spot_checks', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spot_checks', function (Blueprint $table) {
            $table->dropColumn('photo');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_asset_registers', function (Blueprint $table) {
            $table->json('images')->nullable()->after('inspector_name');
        });
    }

    public function down(): void
    {
        Schema::table('unit_asset_registers', function (Blueprint $table) {
            $table->dropColumn('images');
        });
    }
};

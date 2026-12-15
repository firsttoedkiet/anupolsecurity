<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_inspections', function (Blueprint $table) {
            $table->string('inspector_signature', 500)->nullable()->after('signed_attachment');
            $table->string('purchaser_signature', 500)->nullable()->after('inspector_signature');
        });
    }

    public function down(): void
    {
        Schema::table('asset_inspections', function (Blueprint $table) {
            $table->dropColumn(['inspector_signature', 'purchaser_signature']);
        });
    }
};

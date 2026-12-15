<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('asset_inspections', function (Blueprint $table) {
            $table->string('status', 20)->default('draft')->after('notes');
            $table->string('signed_attachment')->nullable()->after('status');
        });
    }

    public function down()
    {
        Schema::table('asset_inspections', function (Blueprint $table) {
            $table->dropColumn(['status', 'signed_attachment']);
        });
    }
};

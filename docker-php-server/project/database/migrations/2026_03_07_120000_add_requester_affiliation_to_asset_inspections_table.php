<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('asset_inspections', function (Blueprint $table) {
            $table->string('requester_affiliation')->nullable()->after('stock_requisition_id');
        });
    }

    public function down()
    {
        Schema::table('asset_inspections', function (Blueprint $table) {
            $table->dropColumn('requester_affiliation');
        });
    }
};

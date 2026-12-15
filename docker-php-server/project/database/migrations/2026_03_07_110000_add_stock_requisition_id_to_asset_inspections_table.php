<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('asset_inspections', function (Blueprint $table) {
            $table->unsignedBigInteger('stock_requisition_id')->nullable()->after('id');
            $table->foreign('stock_requisition_id')->references('id')->on('stock_requisitions')->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::table('asset_inspections', function (Blueprint $table) {
            $table->dropForeign(['stock_requisition_id']);
            $table->dropColumn('stock_requisition_id');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('stock_requisitions', function (Blueprint $table) {
            $table->date('requisition_date')->nullable()->after('warehouse_id');
        });
    }

    public function down()
    {
        Schema::table('stock_requisitions', function (Blueprint $table) {
            $table->dropColumn('requisition_date');
        });
    }
};

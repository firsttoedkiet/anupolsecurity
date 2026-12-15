<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('stock_items', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')->nullable()->after('parent_id');
        });

        $warehouse = DB::table('warehouses')->orderBy('id')->first();
        if ($warehouse) {
            DB::table('stock_items')->whereNull('warehouse_id')->update(['warehouse_id' => $warehouse->id]);
        }
    }

    public function down()
    {
        Schema::table('stock_items', function (Blueprint $table) {
            $table->dropColumn('warehouse_id');
        });
    }
};

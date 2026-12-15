<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('goods_receipt_items', function (Blueprint $table) {
            $table->unsignedBigInteger('stock_item_id')->nullable()->after('goods_receipt_id');
            $table->foreign('stock_item_id')->references('id')->on('stock_items')->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::table('goods_receipt_items', function (Blueprint $table) {
            $table->dropForeign(['stock_item_id']);
            $table->dropColumn('stock_item_id');
        });
    }
};

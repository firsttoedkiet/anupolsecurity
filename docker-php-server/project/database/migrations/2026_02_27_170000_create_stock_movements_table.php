<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // receive, issue, transfer
            $table->unsignedBigInteger('stock_item_id');
            $table->integer('quantity');
            $table->unsignedBigInteger('to_warehouse_id')->nullable();
            $table->unsignedBigInteger('to_stock_item_id')->nullable();
            $table->text('note')->nullable();
            $table->integer('parent_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('stock_item_id')->references('id')->on('stock_items')->onDelete('cascade');
            $table->foreign('to_warehouse_id')->references('id')->on('warehouses')->onDelete('set null');
            $table->foreign('to_stock_item_id')->references('id')->on('stock_items')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('stock_movements');
    }
};

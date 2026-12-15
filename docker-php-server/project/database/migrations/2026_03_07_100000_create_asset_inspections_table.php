<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('asset_inspections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->date('inspected_at');
            $table->unsignedBigInteger('inspector_id')->nullable();
            $table->unsignedBigInteger('purchaser_id')->nullable();
            $table->text('notes')->nullable();
            $table->integer('parent_id')->nullable();
            $table->timestamps();

            $table->foreign('warehouse_id')->references('id')->on('warehouses')->nullOnDelete();
        });

        Schema::create('asset_inspection_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('asset_inspection_id');
            $table->unsignedBigInteger('stock_item_id');
            $table->integer('quantity_normal')->default(0);
            $table->integer('quantity_damaged')->default(0);
            $table->integer('quantity_repair')->default(0);
            $table->integer('quantity_disposed')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('asset_inspection_id')->references('id')->on('asset_inspections')->onDelete('cascade');
            $table->foreign('stock_item_id')->references('id')->on('stock_items')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('asset_inspection_items');
        Schema::dropIfExists('asset_inspections');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('stock_requisitions', function (Blueprint $table) {
            $table->id();
            $table->string('requisition_no', 50);
            $table->unsignedBigInteger('requester_id')->nullable();
            $table->string('requester_name')->nullable();
            $table->string('requester_position')->nullable();
            $table->string('requester_affiliation')->nullable();
            $table->string('purpose'); // operational, new_unit, replacement, other
            $table->string('purpose_other')->nullable();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->string('status')->default('draft'); // draft, submitted, approved, disbursed, completed, rejected
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('disbursed_by')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->unsignedBigInteger('received_by')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamp('recorded_at')->nullable();
            $table->unsignedBigInteger('rejected_by')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->integer('parent_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('requester_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->onDelete('set null');
        });

        Schema::create('stock_requisition_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stock_requisition_id');
            $table->unsignedBigInteger('stock_item_id');
            $table->integer('quantity');
            $table->string('unit', 20)->default('ชิ้น');
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->foreign('stock_requisition_id')->references('id')->on('stock_requisitions')->onDelete('cascade');
            $table->foreign('stock_item_id')->references('id')->on('stock_items')->onDelete('cascade');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->unsignedBigInteger('stock_requisition_id')->nullable()->after('created_by');
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreign('stock_requisition_id')->references('id')->on('stock_requisitions')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropForeign(['stock_requisition_id']);
            $table->dropColumn('stock_requisition_id');
        });
        Schema::dropIfExists('stock_requisition_items');
        Schema::dropIfExists('stock_requisitions');
    }
};

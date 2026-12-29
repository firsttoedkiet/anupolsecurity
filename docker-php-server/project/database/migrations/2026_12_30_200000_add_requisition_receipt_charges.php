<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stock_requisition_receipts')) {
            Schema::create('stock_requisition_receipts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->index();
                $table->unsignedBigInteger('stock_requisition_id')->index();
                $table->unsignedInteger('round_no');
                $table->unsignedBigInteger('guard_user_id')->index();
                $table->unsignedBigInteger('received_by')->nullable();
                $table->timestamp('received_at')->nullable();
                $table->date('charge_date')->nullable()->index();
                $table->decimal('amount', 12, 2)->default(0);
                $table->string('deduction_mode', 32)->default('full');
                $table->unsignedInteger('installments')->default(1);
                $table->string('received_attachment', 500)->nullable();
                $table->timestamps();

                $table->unique(['stock_requisition_id', 'round_no'], 'srr_req_round_unique');
            });
        }

        if (!Schema::hasTable('stock_requisition_receipt_items')) {
            Schema::create('stock_requisition_receipt_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('receipt_id')->index();
                $table->unsignedBigInteger('stock_requisition_item_id')->index();
                $table->unsignedInteger('quantity');
                $table->decimal('unit_price', 12, 2)->default(0);
                $table->boolean('is_chargeable')->default(true);
                $table->decimal('amount', 12, 2)->default(0);
                $table->timestamps();

                $table->unique(['receipt_id', 'stock_requisition_item_id'], 'srri_receipt_item_unique');
            });
        }

        if (Schema::hasTable('stock_requisition_items') && !Schema::hasColumn('stock_requisition_items', 'is_chargeable')) {
            Schema::table('stock_requisition_items', function (Blueprint $table) {
                $table->boolean('is_chargeable')->nullable()->default(null)->after('unit_price');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('stock_requisition_items') && Schema::hasColumn('stock_requisition_items', 'is_chargeable')) {
            Schema::table('stock_requisition_items', function (Blueprint $table) {
                $table->dropColumn('is_chargeable');
            });
        }

        Schema::dropIfExists('stock_requisition_receipt_items');
        Schema::dropIfExists('stock_requisition_receipts');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('goods_receipts')) {
            Schema::table('goods_receipts', function (Blueprint $table) {
                if (!Schema::hasColumn('goods_receipts', 'discrepancy_reason')) {
                    $table->text('discrepancy_reason')->nullable();
                }
                if (!Schema::hasColumn('goods_receipts', 'claim_note')) {
                    $table->text('claim_note')->nullable();
                }
                if (!Schema::hasColumn('goods_receipts', 'is_claim_required')) {
                    $table->boolean('is_claim_required')->default(false);
                }
            });
        }

        if (Schema::hasTable('goods_receipt_items')) {
            Schema::table('goods_receipt_items', function (Blueprint $table) {
                if (!Schema::hasColumn('goods_receipt_items', 'ordered_qty')) {
                    $table->integer('ordered_qty')->default(0);
                }
                if (!Schema::hasColumn('goods_receipt_items', 'backorder_qty')) {
                    $table->integer('backorder_qty')->default(0);
                }
                if (!Schema::hasColumn('goods_receipt_items', 'claim_qty')) {
                    $table->integer('claim_qty')->default(0);
                }
            });
        }

        if (Schema::hasTable('stock_requisitions')) {
            Schema::table('stock_requisitions', function (Blueprint $table) {
                if (!Schema::hasColumn('stock_requisitions', 'is_payroll_deductible')) {
                    $table->boolean('is_payroll_deductible')->default(true);
                }
                if (!Schema::hasColumn('stock_requisitions', 'client_location_id')) {
                    $table->unsignedBigInteger('client_location_id')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('goods_receipts')) {
            $columns = array_values(array_filter(
                ['discrepancy_reason', 'claim_note', 'is_claim_required'],
                fn (string $column) => Schema::hasColumn('goods_receipts', $column)
            ));
            if ($columns !== []) {
                Schema::table('goods_receipts', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('goods_receipt_items')) {
            $columns = array_values(array_filter(
                ['ordered_qty', 'backorder_qty', 'claim_qty'],
                fn (string $column) => Schema::hasColumn('goods_receipt_items', $column)
            ));
            if ($columns !== []) {
                Schema::table('goods_receipt_items', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('stock_requisitions')) {
            $columns = array_values(array_filter(
                ['is_payroll_deductible', 'client_location_id'],
                fn (string $column) => Schema::hasColumn('stock_requisitions', $column)
            ));
            if ($columns !== []) {
                Schema::table('stock_requisitions', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};

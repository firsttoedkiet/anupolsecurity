<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('uniform_returns')) {
            Schema::create('uniform_returns', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->index();
                $table->string('return_no', 50);
                $table->unsignedBigInteger('guard_user_id');
                $table->unsignedBigInteger('stock_item_id');
                $table->unsignedBigInteger('second_hand_stock_item_id')->nullable();
                $table->integer('quantity');
                $table->integer('months_worked')->default(0);
                $table->decimal('original_price', 12, 2);
                $table->decimal('refund_rate', 5, 4)->default(0.5);
                $table->decimal('refund_amount', 12, 2);
                $table->decimal('resale_price', 12, 2);
                $table->string('accounting_status', 30)->default('pending_accounting');
                $table->date('returned_at');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('stock_counts')) {
            Schema::create('stock_counts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->index();
                $table->string('count_no', 50);
                $table->unsignedBigInteger('warehouse_id');
                $table->date('count_date');
                $table->string('status', 30)->default('draft');
                $table->unsignedBigInteger('warehouse_keeper_id')->nullable();
                $table->unsignedBigInteger('counted_by')->nullable();
                $table->unsignedBigInteger('verified_by')->nullable();
                $table->timestamp('counted_at')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->text('reject_reason')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('stock_count_items')) {
            Schema::create('stock_count_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('stock_count_id');
                $table->unsignedBigInteger('stock_item_id');
                $table->integer('system_qty')->default(0);
                $table->integer('counted_qty')->nullable();
                $table->integer('diff_qty')->default(0);
                $table->text('adjustment_reason')->nullable();
                $table->timestamps();

                $table->foreign('stock_count_id')->references('id')->on('stock_counts')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('asset_transfers')) {
            Schema::create('asset_transfers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->index();
                $table->unsignedBigInteger('unit_asset_register_id');
                $table->string('transfer_type', 30);
                $table->unsignedBigInteger('from_client_location_id')->nullable();
                $table->unsignedBigInteger('to_client_location_id')->nullable();
                $table->date('transfer_date');
                $table->text('reason')->nullable();
                $table->unsignedBigInteger('transferred_by')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('unit_asset_registers')) {
            Schema::table('unit_asset_registers', function (Blueprint $table) {
                if (!Schema::hasColumn('unit_asset_registers', 'client_location_id')) {
                    $table->unsignedBigInteger('client_location_id')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('unit_asset_registers') && Schema::hasColumn('unit_asset_registers', 'client_location_id')) {
            Schema::table('unit_asset_registers', function (Blueprint $table) {
                $table->dropColumn('client_location_id');
            });
        }

        if (Schema::hasTable('asset_transfers')) {
            Schema::dropIfExists('asset_transfers');
        }

        if (Schema::hasTable('stock_count_items')) {
            Schema::dropIfExists('stock_count_items');
        }

        if (Schema::hasTable('stock_counts')) {
            Schema::dropIfExists('stock_counts');
        }

        if (Schema::hasTable('uniform_returns')) {
            Schema::dropIfExists('uniform_returns');
        }
    }
};

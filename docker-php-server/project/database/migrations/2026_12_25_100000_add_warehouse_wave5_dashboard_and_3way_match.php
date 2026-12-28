<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stock_low_alerts')) {
            Schema::create('stock_low_alerts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->index();
                $table->unsignedBigInteger('stock_item_id')->index();
                $table->unsignedBigInteger('warehouse_id')->nullable();
                $table->integer('current_qty')->default(0);
                $table->integer('min_stock')->default(0);
                $table->string('status', 50)->default('open');
                $table->unsignedBigInteger('purchase_request_id')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamp('last_checked_at')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('purchase_orders')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_orders', 'payment_term_type')) {
                    $table->string('payment_term_type', 20)->default('credit');
                }
                if (!Schema::hasColumn('purchase_orders', 'credit_days')) {
                    $table->integer('credit_days')->nullable()->default(30);
                }
            });
        }

        if (Schema::hasTable('goods_receipts')) {
            Schema::table('goods_receipts', function (Blueprint $table) {
                if (!Schema::hasColumn('goods_receipts', 'payment_term_type')) {
                    $table->string('payment_term_type', 20)->nullable();
                }
                if (!Schema::hasColumn('goods_receipts', 'invoice_no')) {
                    $table->string('invoice_no', 100)->nullable();
                }
                if (!Schema::hasColumn('goods_receipts', 'invoice_amount')) {
                    $table->decimal('invoice_amount', 15, 2)->nullable();
                }
                if (!Schema::hasColumn('goods_receipts', 'three_way_match_status')) {
                    $table->string('three_way_match_status', 30)->default('pending');
                }
                if (!Schema::hasColumn('goods_receipts', 'hold_reason')) {
                    $table->text('hold_reason')->nullable();
                }
                if (!Schema::hasColumn('goods_receipts', 'ap_due_date')) {
                    $table->date('ap_due_date')->nullable();
                }
                if (!Schema::hasColumn('goods_receipts', 'payment_status')) {
                    $table->string('payment_status', 30)->default('unpaid');
                }
                if (!Schema::hasColumn('goods_receipts', 'payment_proof')) {
                    $table->string('payment_proof')->nullable();
                }
                if (!Schema::hasColumn('goods_receipts', 'paid_at')) {
                    $table->timestamp('paid_at')->nullable();
                }
                if (!Schema::hasColumn('goods_receipts', 'verified_by')) {
                    $table->unsignedBigInteger('verified_by')->nullable();
                }
                if (!Schema::hasColumn('goods_receipts', 'verified_at')) {
                    $table->timestamp('verified_at')->nullable();
                }
                if (!Schema::hasColumn('goods_receipts', 'finance_notes')) {
                    $table->text('finance_notes')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('goods_receipts')) {
            $columns = array_values(array_filter([
                'payment_term_type',
                'invoice_no',
                'invoice_amount',
                'three_way_match_status',
                'hold_reason',
                'ap_due_date',
                'payment_status',
                'payment_proof',
                'paid_at',
                'verified_by',
                'verified_at',
                'finance_notes',
            ], fn (string $column) => Schema::hasColumn('goods_receipts', $column)));

            if ($columns !== []) {
                Schema::table('goods_receipts', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('purchase_orders')) {
            $columns = array_values(array_filter([
                'payment_term_type',
                'credit_days',
            ], fn (string $column) => Schema::hasColumn('purchase_orders', $column)));

            if ($columns !== []) {
                Schema::table('purchase_orders', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        Schema::dropIfExists('stock_low_alerts');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stock_requisitions')) {
            Schema::table('stock_requisitions', function (Blueprint $table) {
                if (!Schema::hasColumn('stock_requisitions', 'head_approved_by')) {
                    $table->unsignedBigInteger('head_approved_by')->nullable();
                }
                if (!Schema::hasColumn('stock_requisitions', 'head_approved_at')) {
                    $table->timestamp('head_approved_at')->nullable();
                }
                if (!Schema::hasColumn('stock_requisitions', 'head_signature')) {
                    $table->text('head_signature')->nullable();
                }
                if (!Schema::hasColumn('stock_requisitions', 'requires_executive_approval')) {
                    $table->boolean('requires_executive_approval')->default(false);
                }
                if (!Schema::hasColumn('stock_requisitions', 'executive_threshold_amount')) {
                    $table->decimal('executive_threshold_amount', 15, 2)->nullable();
                }
                if (!Schema::hasColumn('stock_requisitions', 'executive_approved_by')) {
                    $table->unsignedBigInteger('executive_approved_by')->nullable();
                }
                if (!Schema::hasColumn('stock_requisitions', 'executive_approved_at')) {
                    $table->timestamp('executive_approved_at')->nullable();
                }
                if (!Schema::hasColumn('stock_requisitions', 'executive_signature')) {
                    $table->text('executive_signature')->nullable();
                }
                if (!Schema::hasColumn('stock_requisitions', 'billing_type')) {
                    $table->string('billing_type', 30)->default('chargeable');
                }
                if (!Schema::hasColumn('stock_requisitions', 'payroll_deduction_status')) {
                    $table->string('payroll_deduction_status', 30)->default('none');
                }
                if (!Schema::hasColumn('stock_requisitions', 'discrepancy_received_items')) {
                    $table->json('discrepancy_received_items')->nullable();
                }
                if (!Schema::hasColumn('stock_requisitions', 'discrepancy_notified_at')) {
                    $table->timestamp('discrepancy_notified_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('purchase_orders')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_orders', 'head_approved_by')) {
                    $table->unsignedBigInteger('head_approved_by')->nullable();
                }
                if (!Schema::hasColumn('purchase_orders', 'head_approved_at')) {
                    $table->timestamp('head_approved_at')->nullable();
                }
                if (!Schema::hasColumn('purchase_orders', 'head_approver_signature')) {
                    $table->text('head_approver_signature')->nullable();
                }
                if (!Schema::hasColumn('purchase_orders', 'executive_approved_by')) {
                    $table->unsignedBigInteger('executive_approved_by')->nullable();
                }
                if (!Schema::hasColumn('purchase_orders', 'executive_approved_at')) {
                    $table->timestamp('executive_approved_at')->nullable();
                }
                if (!Schema::hasColumn('purchase_orders', 'executive_approver_signature')) {
                    $table->text('executive_approver_signature')->nullable();
                }
            });
        }

        if (Schema::hasTable('goods_receipts')) {
            Schema::table('goods_receipts', function (Blueprint $table) {
                if (!Schema::hasColumn('goods_receipts', 'vendor_replacement_status')) {
                    $table->string('vendor_replacement_status', 40)->default('none');
                }
                if (!Schema::hasColumn('goods_receipts', 'vendor_replacement_notes')) {
                    $table->text('vendor_replacement_notes')->nullable();
                }
                if (!Schema::hasColumn('goods_receipts', 'vendor_reshipped_at')) {
                    $table->timestamp('vendor_reshipped_at')->nullable();
                }
                if (!Schema::hasColumn('goods_receipts', 'parent_gr_id')) {
                    $table->unsignedBigInteger('parent_gr_id')->nullable();
                }
            });
        }

        if (Schema::hasTable('uniform_returns')) {
            Schema::table('uniform_returns', function (Blueprint $table) {
                if (!Schema::hasColumn('uniform_returns', 'employee_agreed')) {
                    $table->boolean('employee_agreed')->nullable();
                }
                if (!Schema::hasColumn('uniform_returns', 'employee_agreed_at')) {
                    $table->timestamp('employee_agreed_at')->nullable();
                }
                if (!Schema::hasColumn('uniform_returns', 'approval_signature')) {
                    $table->text('approval_signature')->nullable();
                }
                if (!Schema::hasColumn('uniform_returns', 'sendback_reason')) {
                    $table->text('sendback_reason')->nullable();
                }
                if (!Schema::hasColumn('uniform_returns', 'warehouse_verified_at')) {
                    $table->timestamp('warehouse_verified_at')->nullable();
                }
                if (!Schema::hasColumn('uniform_returns', 'warehouse_verified_by')) {
                    $table->unsignedBigInteger('warehouse_verified_by')->nullable();
                }
                if (!Schema::hasColumn('uniform_returns', 'warehouse_intake_status')) {
                    $table->string('warehouse_intake_status', 40)->default('pending_intake');
                }
                if (!Schema::hasColumn('uniform_returns', 'finance_review_status')) {
                    $table->string('finance_review_status', 40)->default('pending');
                }
                if (!Schema::hasColumn('uniform_returns', 'finance_payment_info')) {
                    $table->text('finance_payment_info')->nullable();
                }
                if (!Schema::hasColumn('uniform_returns', 'finance_paid_at')) {
                    $table->timestamp('finance_paid_at')->nullable();
                }
                if (!Schema::hasColumn('uniform_returns', 'finance_paid_by')) {
                    $table->unsignedBigInteger('finance_paid_by')->nullable();
                }
                if (!Schema::hasColumn('uniform_returns', 'finance_payment_proof')) {
                    $table->string('finance_payment_proof')->nullable();
                }
            });
        }

        if (Schema::hasTable('stock_counts')) {
            Schema::table('stock_counts', function (Blueprint $table) {
                if (!Schema::hasColumn('stock_counts', 'freeze_stock_movements')) {
                    $table->boolean('freeze_stock_movements')->default(false);
                }
                if (!Schema::hasColumn('stock_counts', 'hold_reason')) {
                    $table->text('hold_reason')->nullable();
                }
                if (!Schema::hasColumn('stock_counts', 'held_by')) {
                    $table->unsignedBigInteger('held_by')->nullable();
                }
                if (!Schema::hasColumn('stock_counts', 'held_at')) {
                    $table->timestamp('held_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        $drops = [
            'stock_counts' => ['freeze_stock_movements', 'hold_reason', 'held_by', 'held_at'],
            'uniform_returns' => [
                'employee_agreed', 'employee_agreed_at', 'approval_signature', 'sendback_reason',
                'warehouse_verified_at', 'warehouse_verified_by', 'warehouse_intake_status',
                'finance_review_status', 'finance_payment_info', 'finance_paid_at',
                'finance_paid_by', 'finance_payment_proof',
            ],
            'goods_receipts' => ['vendor_replacement_status', 'vendor_replacement_notes', 'vendor_reshipped_at', 'parent_gr_id'],
            'purchase_orders' => [
                'head_approved_by', 'head_approved_at', 'head_approver_signature',
                'executive_approved_by', 'executive_approved_at', 'executive_approver_signature',
            ],
            'stock_requisitions' => [
                'head_approved_by', 'head_approved_at', 'head_signature',
                'requires_executive_approval', 'executive_threshold_amount',
                'executive_approved_by', 'executive_approved_at', 'executive_signature',
                'billing_type', 'payroll_deduction_status',
                'discrepancy_received_items', 'discrepancy_notified_at',
            ],
        ];

        foreach ($drops as $tableName => $cols) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            $existing = array_values(array_filter($cols, fn (string $c) => Schema::hasColumn($tableName, $c)));
            if ($existing !== []) {
                Schema::table($tableName, function (Blueprint $table) use ($existing) {
                    $table->dropColumn($existing);
                });
            }
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Flow 01: Stock Requisitions (delivery, partial issue, discrepancy, payroll notify, profit)
        if (Schema::hasTable('stock_requisitions')) {
            Schema::table('stock_requisitions', function (Blueprint $table) {
                if (!Schema::hasColumn('stock_requisitions', 'delivery_method')) {
                    $table->string('delivery_method', 30)->nullable()->after('purpose_other');
                }
                if (!Schema::hasColumn('stock_requisitions', 'allow_partial_issue')) {
                    $table->boolean('allow_partial_issue')->default(false)->after('delivery_method');
                }
                if (!Schema::hasColumn('stock_requisitions', 'discrepancy_status')) {
                    $table->string('discrepancy_status', 30)->nullable()->after('rejection_reason');
                }
                if (!Schema::hasColumn('stock_requisitions', 'discrepancy_type')) {
                    $table->string('discrepancy_type', 30)->nullable()->after('discrepancy_status');
                }
                if (!Schema::hasColumn('stock_requisitions', 'discrepancy_notes')) {
                    $table->text('discrepancy_notes')->nullable()->after('discrepancy_type');
                }
                if (!Schema::hasColumn('stock_requisitions', 'discrepancy_reported_by')) {
                    $table->unsignedBigInteger('discrepancy_reported_by')->nullable()->after('discrepancy_notes');
                }
                if (!Schema::hasColumn('stock_requisitions', 'discrepancy_reported_at')) {
                    $table->timestamp('discrepancy_reported_at')->nullable()->after('discrepancy_reported_by');
                }
                if (!Schema::hasColumn('stock_requisitions', 'discrepancy_resolved_by')) {
                    $table->unsignedBigInteger('discrepancy_resolved_by')->nullable()->after('discrepancy_reported_at');
                }
                if (!Schema::hasColumn('stock_requisitions', 'discrepancy_resolved_at')) {
                    $table->timestamp('discrepancy_resolved_at')->nullable()->after('discrepancy_resolved_by');
                }
                if (!Schema::hasColumn('stock_requisitions', 'payroll_period')) {
                    $table->string('payroll_period', 50)->nullable()->after('payroll_deduction_installments');
                }
                if (!Schema::hasColumn('stock_requisitions', 'payroll_notified_at')) {
                    $table->timestamp('payroll_notified_at')->nullable()->after('payroll_period');
                }
                if (!Schema::hasColumn('stock_requisitions', 'total_cost_amount')) {
                    $table->decimal('total_cost_amount', 12, 2)->default(0)->after('payroll_notified_at');
                }
                if (!Schema::hasColumn('stock_requisitions', 'total_profit_amount')) {
                    $table->decimal('total_profit_amount', 12, 2)->default(0)->after('total_cost_amount');
                }
            });
        }

        if (Schema::hasTable('stock_requisition_items')) {
            Schema::table('stock_requisition_items', function (Blueprint $table) {
                if (!Schema::hasColumn('stock_requisition_items', 'disbursed_qty')) {
                    $table->integer('disbursed_qty')->default(0)->after('quantity');
                }
                if (!Schema::hasColumn('stock_requisition_items', 'received_qty')) {
                    $table->integer('received_qty')->nullable()->after('disbursed_qty');
                }
                if (!Schema::hasColumn('stock_requisition_items', 'shortage_qty')) {
                    $table->integer('shortage_qty')->default(0)->after('received_qty');
                }
                if (!Schema::hasColumn('stock_requisition_items', 'unit_cost_snapshot')) {
                    $table->decimal('unit_cost_snapshot', 12, 2)->default(0)->after('unit_price');
                }
            });
        }

        // Flow 02: Purchase Requests & Orders (requisition link, cancel tracking) + GR Quarantine
        if (Schema::hasTable('purchase_requests')) {
            Schema::table('purchase_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_requests', 'stock_requisition_id')) {
                    $table->unsignedBigInteger('stock_requisition_id')->nullable()->after('requester_id')->index();
                }
                if (!Schema::hasColumn('purchase_requests', 'cancel_reason')) {
                    $table->text('cancel_reason')->nullable()->after('reject_reason');
                }
                if (!Schema::hasColumn('purchase_requests', 'cancelled_by')) {
                    $table->unsignedBigInteger('cancelled_by')->nullable()->after('cancel_reason');
                }
                if (!Schema::hasColumn('purchase_requests', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
                }
            });
        }

        if (Schema::hasTable('purchase_orders')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_orders', 'cancel_reason')) {
                    $table->text('cancel_reason')->nullable()->after('reject_reason');
                }
                if (!Schema::hasColumn('purchase_orders', 'cancelled_by')) {
                    $table->unsignedBigInteger('cancelled_by')->nullable()->after('cancel_reason');
                }
                if (!Schema::hasColumn('purchase_orders', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
                }
            });
        }

        if (Schema::hasTable('goods_receipt_items')) {
            Schema::table('goods_receipt_items', function (Blueprint $table) {
                if (!Schema::hasColumn('goods_receipt_items', 'quarantine_qty')) {
                    $table->integer('quarantine_qty')->default(0)->after('received_quantity');
                }
                if (!Schema::hasColumn('goods_receipt_items', 'inspection_status')) {
                    $table->string('inspection_status', 30)->default('passed')->after('quarantine_qty');
                }
            });
        }

        // Flow 03: Uniform Buyback (history ref, condition, approval, employee credit, repair cost)
        if (Schema::hasTable('uniform_returns')) {
            Schema::table('uniform_returns', function (Blueprint $table) {
                if (!Schema::hasColumn('uniform_returns', 'source_requisition_id')) {
                    $table->unsignedBigInteger('source_requisition_id')->nullable()->after('guard_user_id');
                }
                if (!Schema::hasColumn('uniform_returns', 'condition_status')) {
                    $table->string('condition_status', 30)->default('usable')->after('quantity');
                }
                if (!Schema::hasColumn('uniform_returns', 'rejection_reason')) {
                    $table->text('rejection_reason')->nullable()->after('condition_status');
                }
                if (!Schema::hasColumn('uniform_returns', 'disposition_notes')) {
                    $table->text('disposition_notes')->nullable()->after('rejection_reason');
                }
                if (!Schema::hasColumn('uniform_returns', 'approval_status')) {
                    $table->string('approval_status', 30)->default('approved')->after('accounting_status');
                }
                if (!Schema::hasColumn('uniform_returns', 'proposed_by')) {
                    $table->unsignedBigInteger('proposed_by')->nullable()->after('approval_status');
                }
                if (!Schema::hasColumn('uniform_returns', 'approved_by')) {
                    $table->unsignedBigInteger('approved_by')->nullable()->after('proposed_by');
                }
                if (!Schema::hasColumn('uniform_returns', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable()->after('approved_by');
                }
                if (!Schema::hasColumn('uniform_returns', 'credit_amount')) {
                    $table->decimal('credit_amount', 12, 2)->default(0)->after('refund_amount');
                }
                if (!Schema::hasColumn('uniform_returns', 'credit_applied_to_payroll')) {
                    $table->boolean('credit_applied_to_payroll')->default(false)->after('credit_amount');
                }
                if (!Schema::hasColumn('uniform_returns', 'repair_cost')) {
                    $table->decimal('repair_cost', 12, 2)->default(0)->after('resale_price');
                }
            });
        }

        // Flow 04: Asset Transfer OP Workflow (request -> handover -> verify -> exception -> close)
        if (Schema::hasTable('asset_transfers')) {
            Schema::table('asset_transfers', function (Blueprint $table) {
                if (!Schema::hasColumn('asset_transfers', 'request_no')) {
                    $table->string('request_no', 50)->nullable()->after('parent_id')->index();
                }
                if (!Schema::hasColumn('asset_transfers', 'status')) {
                    $table->string('status', 30)->default('completed')->after('transfer_type');
                }
                if (!Schema::hasColumn('asset_transfers', 'scheduled_date')) {
                    $table->date('scheduled_date')->nullable()->after('transfer_date');
                }
                if (!Schema::hasColumn('asset_transfers', 'destination_type')) {
                    $table->string('destination_type', 30)->default('site')->after('scheduled_date');
                }
                if (!Schema::hasColumn('asset_transfers', 'warehouse_condition')) {
                    $table->string('warehouse_condition', 30)->nullable()->after('destination_type');
                }
                if (!Schema::hasColumn('asset_transfers', 'serial_numbers')) {
                    $table->text('serial_numbers')->nullable()->after('reason');
                }
                if (!Schema::hasColumn('asset_transfers', 'condition_notes')) {
                    $table->text('condition_notes')->nullable()->after('serial_numbers');
                }
                if (!Schema::hasColumn('asset_transfers', 'is_matched')) {
                    $table->boolean('is_matched')->nullable()->after('condition_notes');
                }
                if (!Schema::hasColumn('asset_transfers', 'exception_notes')) {
                    $table->text('exception_notes')->nullable()->after('is_matched');
                }
                if (!Schema::hasColumn('asset_transfers', 'exception_resolution')) {
                    $table->text('exception_resolution')->nullable()->after('exception_notes');
                }
                if (!Schema::hasColumn('asset_transfers', 'requested_by')) {
                    $table->unsignedBigInteger('requested_by')->nullable()->after('transferred_by');
                }
                if (!Schema::hasColumn('asset_transfers', 'handed_over_by')) {
                    $table->unsignedBigInteger('handed_over_by')->nullable()->after('requested_by');
                }
                if (!Schema::hasColumn('asset_transfers', 'handed_over_at')) {
                    $table->timestamp('handed_over_at')->nullable()->after('handed_over_by');
                }
                if (!Schema::hasColumn('asset_transfers', 'received_by')) {
                    $table->unsignedBigInteger('received_by')->nullable()->after('handed_over_at');
                }
                if (!Schema::hasColumn('asset_transfers', 'received_at')) {
                    $table->timestamp('received_at')->nullable()->after('received_by');
                }
                if (!Schema::hasColumn('asset_transfers', 'custodian_confirmed_by')) {
                    $table->unsignedBigInteger('custodian_confirmed_by')->nullable()->after('received_at');
                }
                if (!Schema::hasColumn('asset_transfers', 'custodian_confirmed_at')) {
                    $table->timestamp('custodian_confirmed_at')->nullable()->after('custodian_confirmed_by');
                }
            });
        }

        // Flow 05: Stock Count 3-stage approval + recount + repair condition
        if (Schema::hasTable('stock_counts')) {
            Schema::table('stock_counts', function (Blueprint $table) {
                if (!Schema::hasColumn('stock_counts', 'approved_by')) {
                    $table->unsignedBigInteger('approved_by')->nullable()->after('verified_by');
                }
                if (!Schema::hasColumn('stock_counts', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable()->after('verified_at');
                }
                if (!Schema::hasColumn('stock_counts', 'recount_count')) {
                    $table->integer('recount_count')->default(0)->after('reject_reason');
                }
            });
        }

        if (Schema::hasTable('stock_count_items')) {
            Schema::table('stock_count_items', function (Blueprint $table) {
                if (!Schema::hasColumn('stock_count_items', 'item_condition')) {
                    $table->string('item_condition', 30)->default('new')->after('stock_item_id');
                }
            });
        }
    }

    public function down(): void
    {
        // Safe non-destructive rollback for new columns only
        $drops = [
            'stock_requisitions' => [
                'delivery_method', 'allow_partial_issue', 'discrepancy_status', 'discrepancy_type',
                'discrepancy_notes', 'discrepancy_reported_by', 'discrepancy_reported_at',
                'discrepancy_resolved_by', 'discrepancy_resolved_at', 'payroll_period',
                'payroll_notified_at', 'total_cost_amount', 'total_profit_amount',
            ],
            'stock_requisition_items' => ['disbursed_qty', 'received_qty', 'shortage_qty', 'unit_cost_snapshot'],
            'purchase_requests' => ['stock_requisition_id', 'cancel_reason', 'cancelled_by', 'cancelled_at'],
            'purchase_orders' => ['cancel_reason', 'cancelled_by', 'cancelled_at'],
            'goods_receipt_items' => ['quarantine_qty', 'inspection_status'],
            'uniform_returns' => [
                'source_requisition_id', 'condition_status', 'rejection_reason', 'disposition_notes',
                'approval_status', 'proposed_by', 'approved_by', 'approved_at',
                'credit_amount', 'credit_applied_to_payroll', 'repair_cost',
            ],
            'asset_transfers' => [
                'request_no', 'status', 'scheduled_date', 'destination_type', 'warehouse_condition',
                'serial_numbers', 'condition_notes', 'is_matched', 'exception_notes', 'exception_resolution',
                'requested_by', 'handed_over_by', 'handed_over_at', 'received_by', 'received_at',
                'custodian_confirmed_by', 'custodian_confirmed_at',
            ],
            'stock_counts' => ['approved_by', 'approved_at', 'recount_count'],
            'stock_count_items' => ['item_condition'],
        ];

        foreach ($drops as $tableName => $cols) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            $existing = array_values(array_filter($cols, fn ($c) => Schema::hasColumn($tableName, $c)));
            if ($existing !== []) {
                Schema::table($tableName, function (Blueprint $table) use ($existing) {
                    $table->dropColumn($existing);
                });
            }
        }
    }
};

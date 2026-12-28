<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('purchase_requests')) {
            Schema::table('purchase_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_requests', 'preparer_signed_by')) {
                    $table->unsignedBigInteger('preparer_signed_by')->nullable();
                }
                if (!Schema::hasColumn('purchase_requests', 'reviewer_signed_by')) {
                    $table->unsignedBigInteger('reviewer_signed_by')->nullable();
                }
                if (!Schema::hasColumn('purchase_requests', 'approver_signed_by')) {
                    $table->unsignedBigInteger('approver_signed_by')->nullable();
                }
            });
        }

        if (Schema::hasTable('purchase_orders')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_orders', 'order_approver_signed_by')) {
                    $table->unsignedBigInteger('order_approver_signed_by')->nullable();
                }
            });
        }

        if (Schema::hasTable('stock_requisitions')) {
            Schema::table('stock_requisitions', function (Blueprint $table) {
                if (!Schema::hasColumn('stock_requisitions', 'requester_signed_by')) {
                    $table->unsignedBigInteger('requester_signed_by')->nullable();
                }
                if (!Schema::hasColumn('stock_requisitions', 'recorder_signed_by')) {
                    $table->unsignedBigInteger('recorder_signed_by')->nullable();
                }
                if (!Schema::hasColumn('stock_requisitions', 'approver_disburse_signed_by')) {
                    $table->unsignedBigInteger('approver_disburse_signed_by')->nullable();
                }
            });
        }

        if (Schema::hasTable('stock_movements')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                if (!Schema::hasColumn('stock_movements', 'reference_type')) {
                    $table->string('reference_type', 100)->nullable();
                }
                if (!Schema::hasColumn('stock_movements', 'reference_id')) {
                    $table->unsignedBigInteger('reference_id')->nullable();
                }
                if (!Schema::hasColumn('stock_movements', 'allow_negative_approved_by')) {
                    $table->unsignedBigInteger('allow_negative_approved_by')->nullable();
                }
                if (!Schema::hasColumn('stock_movements', 'allow_negative_reason')) {
                    $table->text('allow_negative_reason')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('purchase_requests')) {
            $columns = array_values(array_filter(
                ['preparer_signed_by', 'reviewer_signed_by', 'approver_signed_by'],
                fn (string $column) => Schema::hasColumn('purchase_requests', $column)
            ));
            if ($columns !== []) {
                Schema::table('purchase_requests', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('purchase_orders')) {
            if (Schema::hasColumn('purchase_orders', 'order_approver_signed_by')) {
                Schema::table('purchase_orders', function (Blueprint $table) {
                    $table->dropColumn('order_approver_signed_by');
                });
            }
        }

        if (Schema::hasTable('stock_requisitions')) {
            $columns = array_values(array_filter(
                ['requester_signed_by', 'recorder_signed_by', 'approver_disburse_signed_by'],
                fn (string $column) => Schema::hasColumn('stock_requisitions', $column)
            ));
            if ($columns !== []) {
                Schema::table('stock_requisitions', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('stock_movements')) {
            $columns = array_values(array_filter(
                ['reference_type', 'reference_id', 'allow_negative_approved_by', 'allow_negative_reason'],
                fn (string $column) => Schema::hasColumn('stock_movements', $column)
            ));
            if ($columns !== []) {
                Schema::table('stock_movements', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};

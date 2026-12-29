<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('purchase_order_close_requests')) {
            Schema::create('purchase_order_close_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->index();
                $table->unsignedBigInteger('purchase_order_id')->index();
                $table->text('reason');
                $table->string('status', 32)->default('pending_head')->index();
                $table->unsignedBigInteger('requested_by');
                $table->timestamp('requested_at')->nullable();
                $table->unsignedBigInteger('head_approved_by')->nullable();
                $table->timestamp('head_approved_at')->nullable();
                $table->text('head_note')->nullable();
                $table->unsignedBigInteger('executive_approved_by')->nullable();
                $table->timestamp('executive_approved_at')->nullable();
                $table->text('executive_note')->nullable();
                $table->unsignedBigInteger('rejected_by')->nullable();
                $table->timestamp('rejected_at')->nullable();
                $table->text('reject_reason')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('uniform_return_payout_corrections')) {
            Schema::create('uniform_return_payout_corrections', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->index();
                $table->unsignedBigInteger('uniform_return_id')->index();
                $table->string('error_type', 32); // wrong_amount | wrong_person | both
                $table->decimal('approved_amount', 12, 2);
                $table->decimal('actual_paid_amount', 12, 2);
                $table->string('actual_payee', 255)->nullable();
                $table->text('remedy');
                $table->string('evidence_path', 500);
                $table->unsignedBigInteger('recorded_by');
                $table->timestamp('recorded_at')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('purchase_orders')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_orders', 'emergency_requested_at')) {
                    $table->timestamp('emergency_requested_at')->nullable()->after('is_emergency');
                }
                if (!Schema::hasColumn('purchase_orders', 'emergency_overdue_notified_at')) {
                    $table->timestamp('emergency_overdue_notified_at')->nullable()->after('emergency_requested_at');
                }
            });
        }

        if (Schema::hasTable('general_settings')) {
            Schema::table('general_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('general_settings', 'warehouse_emergency_po_approval_days')) {
                    $table->unsignedTinyInteger('warehouse_emergency_po_approval_days')->default(3);
                }
                if (!Schema::hasColumn('general_settings', 'warehouse_count_reminder_day')) {
                    $table->unsignedTinyInteger('warehouse_count_reminder_day')->nullable()->default(25);
                }
                if (!Schema::hasColumn('general_settings', 'warehouse_count_reminder_last_month')) {
                    $table->string('warehouse_count_reminder_last_month', 7)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('general_settings')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $cols = array_filter([
                    'warehouse_emergency_po_approval_days',
                    'warehouse_count_reminder_day',
                    'warehouse_count_reminder_last_month',
                ], fn ($c) => Schema::hasColumn('general_settings', $c));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('purchase_orders')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                $cols = array_filter([
                    'emergency_requested_at',
                    'emergency_overdue_notified_at',
                ], fn ($c) => Schema::hasColumn('purchase_orders', $c));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        Schema::dropIfExists('uniform_return_payout_corrections');
        Schema::dropIfExists('purchase_order_close_requests');
    }
};

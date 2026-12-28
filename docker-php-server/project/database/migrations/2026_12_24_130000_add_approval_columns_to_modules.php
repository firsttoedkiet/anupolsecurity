<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ปิดช่องว่าง SYS-04: ใบลา/ใบเบิกเงินยังเก็บเหตุผลปฏิเสธไม่ได้,
     * ค่าใช้จ่ายไม่มีสถานะอนุมัติเลย (สร้างใหม่ = pending เฉพาะรายการคีย์มือ,
     * ข้อมูลเดิมถือเป็น approved เพื่อให้ยอดรายงานไม่เปลี่ยน)
     * Guarded with hasTable/hasColumn — ปลอดภัยต่อการรันซ้ำ.
     */
    public function up(): void
    {
        if (Schema::hasTable('leaves')) {
            Schema::table('leaves', function (Blueprint $table): void {
                if (! Schema::hasColumn('leaves', 'approved_by')) {
                    $table->unsignedBigInteger('approved_by')->nullable();
                }
                if (! Schema::hasColumn('leaves', 'reject_reason')) {
                    $table->text('reject_reason')->nullable();
                }
            });
        }

        if (Schema::hasTable('withdraw_money')) {
            Schema::table('withdraw_money', function (Blueprint $table): void {
                if (! Schema::hasColumn('withdraw_money', 'reject_reason')) {
                    $table->text('reject_reason')->nullable();
                }
                if (! Schema::hasColumn('withdraw_money', 'approved_by')) {
                    $table->unsignedBigInteger('approved_by')->nullable();
                }
                if (! Schema::hasColumn('withdraw_money', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable();
                }
            });
        }

        // reserve_money มี approved_by/at แล้ว — เพิ่มสถานะปฏิเสธพร้อมเหตุผล (SYS-04)
        if (Schema::hasTable('reserve_money')) {
            Schema::table('reserve_money', function (Blueprint $table): void {
                if (! Schema::hasColumn('reserve_money', 'rejected_by')) {
                    $table->unsignedBigInteger('rejected_by')->nullable();
                }
                if (! Schema::hasColumn('reserve_money', 'rejected_at')) {
                    $table->timestamp('rejected_at')->nullable();
                }
                if (! Schema::hasColumn('reserve_money', 'reject_reason')) {
                    $table->text('reject_reason')->nullable();
                }
            });
        }

        if (Schema::hasTable('job_applications') && ! Schema::hasColumn('job_applications', 'reject_reason')) {
            Schema::table('job_applications', function (Blueprint $table): void {
                $table->text('reject_reason')->nullable();
            });
        }

        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table): void {
                if (! Schema::hasColumn('expenses', 'created_by')) {
                    $table->unsignedBigInteger('created_by')->nullable();
                }
                if (! Schema::hasColumn('expenses', 'approval_status')) {
                    $table->string('approval_status', 20)->default('approved');
                }
                if (! Schema::hasColumn('expenses', 'approved_by')) {
                    $table->unsignedBigInteger('approved_by')->nullable();
                }
                if (! Schema::hasColumn('expenses', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable();
                }
                if (! Schema::hasColumn('expenses', 'reject_reason')) {
                    $table->text('reject_reason')->nullable();
                }
            });

            Schema::table('expenses', function (Blueprint $table): void {
                $table->index(['parent_id', 'approval_status'], 'expense_parent_approval_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('expenses') && Schema::hasColumn('expenses', 'approval_status')) {
            Schema::table('expenses', function (Blueprint $table): void {
                $table->dropIndex('expense_parent_approval_index');
                $table->dropColumn(['created_by', 'approval_status', 'approved_by', 'approved_at', 'reject_reason']);
            });
        }

        if (Schema::hasTable('withdraw_money')) {
            $drop = array_filter(['reject_reason', 'approved_by', 'approved_at'], function ($c) {
                return Schema::hasColumn('withdraw_money', $c);
            });
            if (! empty($drop)) {
                Schema::table('withdraw_money', function (Blueprint $table) use ($drop): void {
                    $table->dropColumn($drop);
                });
            }
        }

        if (Schema::hasTable('reserve_money')) {
            $drop = array_filter(['rejected_by', 'rejected_at', 'reject_reason'], function ($c) {
                return Schema::hasColumn('reserve_money', $c);
            });
            if (! empty($drop)) {
                Schema::table('reserve_money', function (Blueprint $table) use ($drop): void {
                    $table->dropColumn($drop);
                });
            }
        }

        if (Schema::hasTable('job_applications') && Schema::hasColumn('job_applications', 'reject_reason')) {
            Schema::table('job_applications', function (Blueprint $table): void {
                $table->dropColumn('reject_reason');
            });
        }

        if (Schema::hasTable('leaves')) {
            Schema::table('leaves', function (Blueprint $table): void {
                if (Schema::hasColumn('leaves', 'approved_by')) {
                    $table->dropColumn('approved_by');
                }
                if (Schema::hasColumn('leaves', 'reject_reason')) {
                    $table->dropColumn('reject_reason');
                }
            });
        }
    }
};

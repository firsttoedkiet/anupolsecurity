<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stock_requisitions') && !Schema::hasColumn('stock_requisitions', 'stock_ready_notified_at')) {
            Schema::table('stock_requisitions', function (Blueprint $table) {
                $table->timestamp('stock_ready_notified_at')->nullable()->after('disbursed_at');
            });
        }

        if (Schema::hasTable('goods_receipts')) {
            Schema::table('goods_receipts', function (Blueprint $table) {
                if (!Schema::hasColumn('goods_receipts', 'items_checked_by')) {
                    $table->unsignedBigInteger('items_checked_by')->nullable()->after('verified_at');
                }
                if (!Schema::hasColumn('goods_receipts', 'items_checked_at')) {
                    $table->timestamp('items_checked_at')->nullable()->after('items_checked_by');
                }
            });
        }

        if (Schema::hasTable('uniform_returns') && !Schema::hasColumn('uniform_returns', 'photo_paths')) {
            Schema::table('uniform_returns', function (Blueprint $table) {
                $table->json('photo_paths')->nullable()->after('notes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('stock_requisitions') && Schema::hasColumn('stock_requisitions', 'stock_ready_notified_at')) {
            Schema::table('stock_requisitions', function (Blueprint $table) {
                $table->dropColumn('stock_ready_notified_at');
            });
        }

        if (Schema::hasTable('goods_receipts')) {
            Schema::table('goods_receipts', function (Blueprint $table) {
                $cols = array_filter(['items_checked_by', 'items_checked_at'], fn ($c) => Schema::hasColumn('goods_receipts', $c));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('uniform_returns') && Schema::hasColumn('uniform_returns', 'photo_paths')) {
            Schema::table('uniform_returns', function (Blueprint $table) {
                $table->dropColumn('photo_paths');
            });
        }
    }
};

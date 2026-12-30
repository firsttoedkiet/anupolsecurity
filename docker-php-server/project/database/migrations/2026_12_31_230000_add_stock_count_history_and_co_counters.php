<?php

use App\Models\StockCount;
use App\Models\StockCountHistory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback #23: รอบการตรวจนับ ผู้ร่วมตรวจนับ และประวัติทุกรอบที่ไม่ถูกเขียนทับ
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('stock_counts', 'cycle_type')) {
            Schema::table('stock_counts', fn (Blueprint $t) => $t->string('cycle_type', 30)->default('monthly')->after('count_no'));
        }
        if (!Schema::hasColumn('stock_counts', 'cycle_label')) {
            Schema::table('stock_counts', fn (Blueprint $t) => $t->string('cycle_label', 100)->nullable()->after('cycle_type'));
        }
        DB::table('stock_counts')->whereNull('cycle_label')->whereNotNull('count_date')
            ->update(['cycle_label' => DB::raw("CONCAT('ประจำเดือน ', DATE_FORMAT(count_date, '%m'), '/', YEAR(count_date) + 543)")]);

        if (!Schema::hasTable('stock_count_co_counters')) {
            Schema::create('stock_count_co_counters', function (Blueprint $t) {
                $t->id();
                $t->foreignId('stock_count_id')->constrained('stock_counts')->cascadeOnDelete();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->timestamps();
                $t->unique(['stock_count_id', 'user_id']);
            });
        }

        if (!Schema::hasTable('stock_count_histories')) {
            Schema::create('stock_count_histories', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('parent_id')->index();
                $t->foreignId('stock_count_id')->constrained('stock_counts')->cascadeOnDelete();
                $t->unsignedInteger('round_no')->default(1);
                $t->string('action', 40);
                $t->unsignedBigInteger('actor_id')->nullable();
                $t->json('co_counter_ids')->nullable();
                $t->json('co_counter_names')->nullable();
                $t->timestamp('occurred_at')->useCurrent();
                $t->text('notes')->nullable();
                $t->json('items_snapshot')->nullable();
                $t->timestamps();
            });
        }

        // ใบเดิมเหลือเฉพาะผลนับรอบล่าสุด จึงสร้างประวัติย้อนหลังได้หนึ่งแถว
        StockCount::with('items.stockItem')->whereNotNull('counted_at')->whereDoesntHave('histories')
            ->chunkById(100, fn ($counts) => $counts->each(fn (StockCount $count) => StockCountHistory::create([
                'parent_id' => $count->parent_id,
                'stock_count_id' => $count->id,
                'round_no' => StockCountHistory::roundOfLatestCount($count),
                'action' => 'counted',
                'actor_id' => $count->counted_by,
                'occurred_at' => $count->counted_at,
                'notes' => 'สร้างย้อนหลังจากผลนับล่าสุดก่อนเริ่มเก็บประวัติ',
                'items_snapshot' => $count->itemsSnapshot(),
            ])));
    }

    public function down(): void
    {
        // เป็นหลักฐานตรวจสอบย้อนหลัง จึงไม่ลบ
    }
};

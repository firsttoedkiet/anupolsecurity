<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @return array<string, array<string, callable>> */
    private function columns(): array
    {
        return [
            'stock_requisitions' => [
                'discrepancy_checked_by' => fn (Blueprint $t) => $t->unsignedBigInteger('discrepancy_checked_by')->nullable(),
                'discrepancy_checked_at' => fn (Blueprint $t) => $t->dateTime('discrepancy_checked_at')->nullable(),
                'discrepancy_check_note' => fn (Blueprint $t) => $t->text('discrepancy_check_note')->nullable(),
            ],
            // ว่าง = ไม่มีชุดที่ต้องคืน หรือเป็นใบเก่าก่อนมีขั้นนี้
            'uniform_returns' => [
                'item_return_status' => fn (Blueprint $t) => $t->string('item_return_status', 20)->nullable(),
                'item_returned_by' => fn (Blueprint $t) => $t->unsignedBigInteger('item_returned_by')->nullable(),
                'item_returned_at' => fn (Blueprint $t) => $t->dateTime('item_returned_at')->nullable(),
                'item_return_note' => fn (Blueprint $t) => $t->text('item_return_note')->nullable(),
                'item_return_ack_by' => fn (Blueprint $t) => $t->unsignedBigInteger('item_return_ack_by')->nullable(),
                'item_return_ack_at' => fn (Blueprint $t) => $t->dateTime('item_return_ack_at')->nullable(),
                'item_return_proof' => fn (Blueprint $t) => $t->string('item_return_proof')->nullable(),
            ],
        ];
    }

    public function up(): void
    {
        foreach ($this->columns() as $table => $columns) {
            foreach ($columns as $name => $define) {
                if (Schema::hasTable($table) && !Schema::hasColumn($table, $name)) {
                    Schema::table($table, fn (Blueprint $t) => $define($t));
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->columns() as $table => $columns) {
            foreach (array_keys($columns) as $name) {
                if (Schema::hasColumn($table, $name)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropColumn($name));
                }
            }
        }
    }
};

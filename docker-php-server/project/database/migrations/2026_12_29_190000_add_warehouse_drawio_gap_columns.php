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
            'purchase_requests' => [
                'purchase_reason' => fn (Blueprint $t) => $t->text('purchase_reason')->nullable(),
            ],
            'uniform_returns' => [
                'revised_by' => fn (Blueprint $t) => $t->unsignedBigInteger('revised_by')->nullable(),
                'intake_counted_qty' => fn (Blueprint $t) => $t->unsignedInteger('intake_counted_qty')->nullable(),
                'intake_condition' => fn (Blueprint $t) => $t->string('intake_condition', 20)->nullable(),
            ],
            'stock_counts' => [
                'cutoff_at' => fn (Blueprint $t) => $t->dateTime('cutoff_at')->nullable(),
                'variance_explained_by' => fn (Blueprint $t) => $t->unsignedBigInteger('variance_explained_by')->nullable(),
                'variance_explained_at' => fn (Blueprint $t) => $t->dateTime('variance_explained_at')->nullable(),
                'disbursement_issue' => fn (Blueprint $t) => $t->boolean('disbursement_issue')->default(false),
                'faulty_requisition_id' => fn (Blueprint $t) => $t->unsignedBigInteger('faulty_requisition_id')->nullable(),
            ],
            'stock_count_items' => [
                'proposed_adjust_qty' => fn (Blueprint $t) => $t->integer('proposed_adjust_qty')->nullable(),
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

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = ['head_approval_note', 'executive_approval_note'];

    public function up(): void
    {
        foreach (self::COLUMNS as $column) {
            if (!Schema::hasColumn('stock_requisitions', $column)) {
                Schema::table('stock_requisitions', fn (Blueprint $table) => $table->text($column)->nullable());
            }
        }
    }

    public function down(): void
    {
        Schema::table('stock_requisitions', fn (Blueprint $table) => $table->dropColumn(self::COLUMNS));
    }
};

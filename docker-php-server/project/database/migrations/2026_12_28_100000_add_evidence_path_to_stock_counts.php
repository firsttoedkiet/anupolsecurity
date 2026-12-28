<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stock_counts') && !Schema::hasColumn('stock_counts', 'evidence_path')) {
            Schema::table('stock_counts', function (Blueprint $table) {
                $table->string('evidence_path', 500)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('stock_counts') && Schema::hasColumn('stock_counts', 'evidence_path')) {
            Schema::table('stock_counts', function (Blueprint $table) {
                $table->dropColumn('evidence_path');
            });
        }
    }
};

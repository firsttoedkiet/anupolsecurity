<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pay_rolls')) {
            return;
        }

        if (! Schema::hasColumn('pay_rolls', 'deleted_at')) {
            Schema::table('pay_rolls', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('pay_rolls')) {
            return;
        }

        if (Schema::hasColumn('pay_rolls', 'deleted_at')) {
            Schema::table('pay_rolls', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};

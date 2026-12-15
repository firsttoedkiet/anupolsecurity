<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('attendances')) {
            return;
        }

        if (! Schema::hasColumn('attendances', 'early_checkout_fine')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->decimal('early_checkout_fine', 12, 2)
                    ->default(0)
                    ->nullable()
                    ->after('late_fine')
                    ->comment('ค่าปรับออกก่อนเวลาเลิกกะ');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('attendances')) {
            return;
        }

        if (Schema::hasColumn('attendances', 'early_checkout_fine')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->dropColumn('early_checkout_fine');
            });
        }
    }
};

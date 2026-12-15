<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('general_settings')) {
            return;
        }

        if (! Schema::hasColumn('general_settings', 'rate_fine_early_checkout')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->decimal('rate_fine_early_checkout', 12, 2)
                    ->default(50)
                    ->after('rate_fine')
                    ->comment('ค่าปรับออกก่อนเวลาเลิกกะ (บาท/วัน)');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('general_settings')) {
            return;
        }

        if (Schema::hasColumn('general_settings', 'rate_fine_early_checkout')) {
            Schema::table('general_settings', function (Blueprint $table) {
                $table->dropColumn('rate_fine_early_checkout');
            });
        }
    }
};

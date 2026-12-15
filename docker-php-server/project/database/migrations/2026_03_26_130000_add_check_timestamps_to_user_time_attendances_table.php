<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_time_attendances')) {
            return;
        }

        if (!Schema::hasColumn('user_time_attendances', 'check_in_at')) {
            Schema::table('user_time_attendances', function (Blueprint $table) {
                $table->timestamp('check_in_at')->nullable()->after('check_in_longitude');
            });
        }

        if (!Schema::hasColumn('user_time_attendances', 'check_out_at')) {
            Schema::table('user_time_attendances', function (Blueprint $table) {
                $table->timestamp('check_out_at')->nullable()->after('check_out_longitude');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('user_time_attendances')) {
            return;
        }

        $drop = array_values(array_filter([
            Schema::hasColumn('user_time_attendances', 'check_in_at') ? 'check_in_at' : null,
            Schema::hasColumn('user_time_attendances', 'check_out_at') ? 'check_out_at' : null,
        ]));

        if ($drop !== []) {
            Schema::table('user_time_attendances', function (Blueprint $table) use ($drop) {
                $table->dropColumn($drop);
            });
        }
    }
};

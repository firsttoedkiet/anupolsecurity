<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reserve_money', function (Blueprint $table) {
            $table->unsignedBigInteger('requester_user_id')->nullable()->after('created_by');
        });

        if (Schema::hasColumn('reserve_money', 'created_by')) {
            DB::table('reserve_money')
                ->whereNull('requester_user_id')
                ->whereNotNull('created_by')
                ->update(['requester_user_id' => DB::raw('created_by')]);
        }
    }

    public function down(): void
    {
        Schema::table('reserve_money', function (Blueprint $table) {
            $table->dropColumn('requester_user_id');
        });
    }
};

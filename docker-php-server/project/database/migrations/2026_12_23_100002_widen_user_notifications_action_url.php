<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_notifications') && Schema::hasColumn('user_notifications', 'action_url')) {
            DB::statement('ALTER TABLE `user_notifications` MODIFY `action_url` VARCHAR(1000) NULL');
        }
    }

    public function down(): void
    {
        // Keep widened column safely.
    }
};

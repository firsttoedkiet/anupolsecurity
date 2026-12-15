<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('logged_histories')) {
            return;
        }

        if (! Schema::hasColumn('logged_histories', 'deleted_at')) {
            Schema::table('logged_histories', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('logged_histories')) {
            return;
        }

        if (Schema::hasColumn('logged_histories', 'deleted_at')) {
            Schema::table('logged_histories', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};

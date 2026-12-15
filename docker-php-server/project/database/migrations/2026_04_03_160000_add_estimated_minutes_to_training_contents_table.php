<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_contents', function (Blueprint $table) {
            $table->unsignedSmallInteger('estimated_minutes')->nullable()->after('sort_order');
        });
    }

    public function down(): void
    {
        Schema::table('training_contents', function (Blueprint $table) {
            $table->dropColumn('estimated_minutes');
        });
    }
};

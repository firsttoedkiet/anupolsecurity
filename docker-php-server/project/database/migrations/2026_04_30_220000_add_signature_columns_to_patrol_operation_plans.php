<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patrol_operation_plans', function (Blueprint $table) {
            $table->string('prepared_signature', 512)->nullable()->after('prepared_at');
            $table->string('approved_signature', 512)->nullable()->after('approved_at');
        });
    }

    public function down(): void
    {
        Schema::table('patrol_operation_plans', function (Blueprint $table) {
            $table->dropColumn(['prepared_signature', 'approved_signature']);
        });
    }
};

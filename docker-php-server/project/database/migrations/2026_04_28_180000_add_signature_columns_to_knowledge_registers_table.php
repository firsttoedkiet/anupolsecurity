<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('knowledge_registers', function (Blueprint $table) {
            $table->string('prepared_by_signature', 512)->nullable()->after('approved_by_position');
            $table->string('approved_by_signature', 512)->nullable()->after('prepared_by_signature');
        });
    }

    public function down(): void
    {
        Schema::table('knowledge_registers', function (Blueprint $table) {
            $table->dropColumn(['prepared_by_signature', 'approved_by_signature']);
        });
    }
};

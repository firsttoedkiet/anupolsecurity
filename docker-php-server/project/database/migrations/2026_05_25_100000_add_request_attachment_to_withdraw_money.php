<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('withdraw_money', function (Blueprint $table) {
            $table->string('request_attachment', 255)->nullable()->after('notes');
            $table->string('request_attachment_original', 255)->nullable()->after('request_attachment');
        });
    }

    public function down(): void
    {
        Schema::table('withdraw_money', function (Blueprint $table) {
            $table->dropColumn(['request_attachment', 'request_attachment_original']);
        });
    }
};

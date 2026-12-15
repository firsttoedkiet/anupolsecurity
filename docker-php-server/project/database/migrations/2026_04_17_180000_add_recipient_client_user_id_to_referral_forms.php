<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('referral_forms', function (Blueprint $table) {
            $table->unsignedBigInteger('recipient_client_user_id')->nullable()->after('recipient_line');
            $table->foreign('recipient_client_user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('referral_forms', function (Blueprint $table) {
            $table->dropForeign(['recipient_client_user_id']);
            $table->dropColumn('recipient_client_user_id');
        });
    }
};

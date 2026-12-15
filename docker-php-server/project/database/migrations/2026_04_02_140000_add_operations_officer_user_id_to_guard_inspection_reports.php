<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guard_inspection_reports', function (Blueprint $table) {
            $table->unsignedBigInteger('operations_officer_user_id')->nullable()->after('parent_id');
            $table->foreign('operations_officer_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('guard_inspection_reports', function (Blueprint $table) {
            $table->dropForeign(['operations_officer_user_id']);
            $table->dropColumn('operations_officer_user_id');
        });
    }
};

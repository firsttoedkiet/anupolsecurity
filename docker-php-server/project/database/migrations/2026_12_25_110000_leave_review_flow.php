<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('leave_reviewers')->nullable();
        });
        Schema::table('leaves', function (Blueprint $table) {
            $table->json('review_chain')->nullable();
            $table->json('review_log')->nullable();
            $table->text('rejection_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('leaves', fn (Blueprint $table) => $table->dropColumn(['review_chain', 'review_log', 'rejection_reason']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('leave_reviewers'));
    }
};

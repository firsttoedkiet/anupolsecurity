<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('check_in_locations', function (Blueprint $table) {
            $table->foreignId('team_leader_user_id')
                ->nullable()
                ->after('sort_order')
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('deputy_team_leader_user_id')
                ->nullable()
                ->after('team_leader_user_id')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('check_in_locations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deputy_team_leader_user_id');
            $table->dropConstrainedForeignId('team_leader_user_id');
        });
    }
};

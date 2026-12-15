<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_user_assignments', function (Blueprint $table) {
            $table->dropUnique('client_user_assign_parent_user_client_unique');
        });

        Schema::table('client_user_assignments', function (Blueprint $table) {
            $table->date('start_date')->nullable()->after('client_id');
            $table->date('end_date')->nullable()->after('start_date');
            $table->unsignedBigInteger('location')->nullable()->index()->after('end_date');
            $table->unsignedBigInteger('duty_time')->nullable()->index()->after('location');
            $table->text('notes')->nullable()->after('duty_time');
        });
    }

    public function down(): void
    {
        Schema::table('client_user_assignments', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'end_date', 'location', 'duty_time', 'notes']);
        });

        Schema::table('client_user_assignments', function (Blueprint $table) {
            $table->unique(['parent_id', 'user_id', 'client_id'], 'client_user_assign_parent_user_client_unique');
        });
    }
};

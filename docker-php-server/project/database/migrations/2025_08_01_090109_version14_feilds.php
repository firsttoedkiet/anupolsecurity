<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->text('sms_message')->nullable();
            $table->integer('enabled_sms')->default(0);
        });

        Schema::table('guards', function (Blueprint $table) {
            $table->integer('pay_per_hour')->default(0);
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->integer('generate_payroll')->default(0);
        });

        DB::statement('ALTER TABLE settings MODIFY value text');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropColumn('sms_message');
            $table->dropColumn('enabled_sms');
        });

        Schema::table('guards', function (Blueprint $table) {
            $table->dropColumn('pay_per_hour');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn('generate_payroll');
        });

        DB::statement('ALTER TABLE settings MODIFY value VARCHAR(191)');
    }
};

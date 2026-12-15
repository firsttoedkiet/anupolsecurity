<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('contract_users', function (Blueprint $table) {
            if (!Schema::hasColumn('contract_users', 'signed_attachment')) {
                $table->string('signed_attachment', 500)->nullable()->after('hourly_rate')->comment('เอกสารสัญญาที่เซ็นแล้ว');
            }
        });
    }

    public function down()
    {
        Schema::table('contract_users', function (Blueprint $table) {
            if (Schema::hasColumn('contract_users', 'signed_attachment')) {
                $table->dropColumn('signed_attachment');
            }
        });
    }
};

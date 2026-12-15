<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('contract_users', function (Blueprint $table) {
            if (!Schema::hasColumn('contract_users', 'contract_number')) {
                $table->string('contract_number', 50)->nullable()->after('id')->comment('หมายเลขเอกสารสัญญา');
            }
        });
    }

    public function down()
    {
        Schema::table('contract_users', function (Blueprint $table) {
            if (Schema::hasColumn('contract_users', 'contract_number')) {
                $table->dropColumn('contract_number');
            }
        });
    }
};

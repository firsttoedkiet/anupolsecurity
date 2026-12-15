<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('stock_requisitions', function (Blueprint $table) {
            $table->string('signed_attachment')->nullable()->after('rejection_reason');
        });
    }

    public function down()
    {
        Schema::table('stock_requisitions', function (Blueprint $table) {
            $table->dropColumn('signed_attachment');
        });
    }
};

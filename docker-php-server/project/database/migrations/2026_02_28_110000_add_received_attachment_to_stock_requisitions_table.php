<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('stock_requisitions', function (Blueprint $table) {
            $table->string('received_attachment')->nullable()->after('signed_attachment');
        });
    }

    public function down()
    {
        Schema::table('stock_requisitions', function (Blueprint $table) {
            $table->dropColumn('received_attachment');
        });
    }
};

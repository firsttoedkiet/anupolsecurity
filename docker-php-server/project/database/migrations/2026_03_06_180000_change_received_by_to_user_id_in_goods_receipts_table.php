<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('goods_receipts', function (Blueprint $table) {
            $table->dropColumn('received_by');
        });
        Schema::table('goods_receipts', function (Blueprint $table) {
            $table->unsignedBigInteger('received_by')->nullable()->after('receipt_date');
            $table->foreign('received_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::table('goods_receipts', function (Blueprint $table) {
            $table->dropForeign(['received_by']);
            $table->dropColumn('received_by');
        });
        Schema::table('goods_receipts', function (Blueprint $table) {
            $table->string('received_by')->nullable()->after('receipt_date');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->text('reject_reason')->nullable()->after('signed_attachment');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->text('reject_reason')->nullable()->after('signed_attachment');
        });
    }

    public function down()
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropColumn('reject_reason');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn('reject_reason');
        });
    }
};

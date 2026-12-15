<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        DB::table('purchase_requests')
            ->where('status', 'submitted')
            ->whereNull('signed_attachment')
            ->update(['status' => 'pending']);

        DB::table('purchase_orders')
            ->where('status', 'submitted')
            ->whereNull('signed_attachment')
            ->update(['status' => 'pending']);
    }

    public function down()
    {
        DB::table('purchase_requests')
            ->where('status', 'pending')
            ->whereNull('signed_attachment')
            ->update(['status' => 'submitted']);

        DB::table('purchase_orders')
            ->where('status', 'pending')
            ->whereNull('signed_attachment')
            ->update(['status' => 'submitted']);
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        DB::table('users')
            ->where('lang', 'en')
            ->update(['lang' => 'english']);
    }

    public function down()
    {
        // Cannot reliably revert - users may have manually selected English
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_new', function (Blueprint $table) {
            $table->unsignedBigInteger('client_location_id')->nullable()->after('client_id');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_new', function (Blueprint $table) {
            $table->dropColumn('client_location_id');
        });
    }
};

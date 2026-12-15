<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('security_employment_contracts', function (Blueprint $table) {
            $table->text('invoice_note')->nullable()->after('invoice_new_id');
        });
    }

    public function down(): void
    {
        Schema::table('security_employment_contracts', function (Blueprint $table) {
            $table->dropColumn('invoice_note');
        });
    }
};

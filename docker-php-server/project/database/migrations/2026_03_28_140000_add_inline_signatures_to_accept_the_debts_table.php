<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accept_the_debts', function (Blueprint $table) {
            $table->string('debtor_signature', 500)->nullable()->after('attachment');
            $table->string('witness_writer_signature', 500)->nullable()->after('debtor_signature');
            $table->string('witness_signature', 500)->nullable()->after('witness_writer_signature');
        });
    }

    public function down(): void
    {
        Schema::table('accept_the_debts', function (Blueprint $table) {
            $table->dropColumn(['debtor_signature', 'witness_writer_signature', 'witness_signature']);
        });
    }
};

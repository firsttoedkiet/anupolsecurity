<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->string('sign_proposer', 500)->nullable()->after('signed_document');
            $table->string('sign_managing_director', 500)->nullable()->after('sign_proposer');
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->dropColumn(['sign_proposer', 'sign_managing_director']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->string('sign_recipient')->nullable()->after('attachment');
            $table->string('sign_authorized_signatory')->nullable()->after('sign_recipient');
            $table->string('sign_customer')->nullable()->after('sign_authorized_signatory');
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn(['sign_recipient', 'sign_authorized_signatory', 'sign_customer']);
        });
    }
};

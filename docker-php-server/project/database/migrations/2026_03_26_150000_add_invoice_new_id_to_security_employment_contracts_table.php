<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('security_employment_contracts', function (Blueprint $table) {
            $table->unsignedBigInteger('invoice_new_id')->nullable()->after('updated_by');
            $table->foreign('invoice_new_id')
                ->references('id')
                ->on('invoice_new')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('security_employment_contracts', function (Blueprint $table) {
            $table->dropForeign(['invoice_new_id']);
            $table->dropColumn('invoice_new_id');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_new', function (Blueprint $table) {
            $table->string('sign_payment_appointment_receiver')->nullable()->after('attachment');
            $table->string('sign_invoice_receiver')->nullable()->after('sign_payment_appointment_receiver');
            $table->string('sign_invoice_submitter')->nullable()->after('sign_invoice_receiver');
            $table->string('sign_authorized_signatory')->nullable()->after('sign_invoice_submitter');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_new', function (Blueprint $table) {
            $table->dropColumn([
                'sign_payment_appointment_receiver',
                'sign_invoice_receiver',
                'sign_invoice_submitter',
                'sign_authorized_signatory',
            ]);
        });
    }
};

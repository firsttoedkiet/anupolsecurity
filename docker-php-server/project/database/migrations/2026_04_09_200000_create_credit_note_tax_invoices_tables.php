<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_note_tax_invoices', function (Blueprint $table) {
            $table->id();
            $table->integer('credit_note_prefix_id')->default(0);
            $table->integer('parent_id')->default(0);
            $table->unsignedBigInteger('client_id')->nullable();
            $table->unsignedBigInteger('client_location_id')->nullable();
            $table->unsignedBigInteger('invoice_new_id')->nullable();
            $table->unsignedBigInteger('receipt_id')->nullable();
            $table->string('customer_name')->nullable();
            $table->text('customer_address')->nullable();
            $table->string('customer_tax_id')->nullable();
            $table->date('receipt_date')->nullable();
            $table->string('book_no', 20)->nullable();
            $table->string('ref_no', 50)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('attachment', 255)->nullable();
            $table->boolean('vat_included')->default(true);
            $table->date('period_start_date')->nullable();
            $table->date('period_end_date')->nullable();
            $table->string('sign_recipient')->nullable();
            $table->string('sign_authorized_signatory')->nullable();
            $table->string('sign_customer')->nullable();
            $table->timestamps();

            $table->foreign('client_location_id')->references('id')->on('client_locations')->nullOnDelete();
            $table->foreign('invoice_new_id')->references('id')->on('invoice_new')->nullOnDelete();
            $table->foreign('receipt_id')->references('id')->on('receipts')->nullOnDelete();
        });

        Schema::create('credit_note_tax_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('credit_note_tax_invoice_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedBigInteger('invoice_new_id')->nullable();
            $table->integer('sort_order')->default(0);
            $table->text('description')->nullable();
            $table->decimal('quantity', 12, 2)->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('amount', 12, 2)->default(0);
            $table->boolean('is_deduction')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('credit_note_tax_invoice_id', 'cnti_items_cnti_id_fk')
                ->references('id')->on('credit_note_tax_invoices')->onDelete('cascade');
            $table->foreign('invoice_new_id')->references('id')->on('invoice_new')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_note_tax_invoice_items');
        Schema::dropIfExists('credit_note_tax_invoices');
    }
};

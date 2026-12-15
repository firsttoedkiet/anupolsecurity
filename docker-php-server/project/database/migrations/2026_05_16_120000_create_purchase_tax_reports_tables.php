<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_tax_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->unsignedSmallInteger('report_year');
            $table->unsignedTinyInteger('report_month');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['parent_id', 'report_year', 'report_month']);
        });

        Schema::create('purchase_tax_report_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_tax_report_id')->constrained('purchase_tax_reports')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('goods_receipt_id')->nullable()->constrained('goods_receipts')->nullOnDelete();
            $table->string('receipt_no', 100)->nullable();
            $table->string('supplier_tax_id', 32)->nullable();
            $table->string('supplier_name', 500)->nullable();
            $table->date('document_date')->nullable();
            $table->decimal('amount_ex_vat', 15, 2)->default(0);
            $table->decimal('vat_amount', 15, 2)->default(0);
            $table->decimal('penalty', 15, 2)->default(0);
            $table->decimal('total_gross', 15, 2)->default(0);
            $table->decimal('wht_pnd53', 15, 2)->default(0);
            $table->decimal('net_amount', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_tax_report_lines');
        Schema::dropIfExists('purchase_tax_reports');
    }
};

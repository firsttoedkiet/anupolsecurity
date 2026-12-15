<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_evaluation_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('document_no', 50)->index();
            $table->date('period_from');
            $table->date('period_to');
            $table->string('report_year_label', 64)->nullable()->comment('ประจำปี (แสดงบนเอกสาร)');
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('vendor_evaluation_record_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vendor_evaluation_record_id');
            $table->foreign('vendor_evaluation_record_id', 'ver_lines_record_fk')
                ->references('id')
                ->on('vendor_evaluation_records')
                ->cascadeOnDelete();
            $table->unsignedInteger('line_no')->default(0);
            $table->unsignedBigInteger('vendor_selection_id')->nullable()->index();
            $table->foreign('vendor_selection_id', 'ver_lines_vs_fk')
                ->references('id')
                ->on('vendor_selections')
                ->nullOnDelete();
            $table->string('company_name', 500);
            $table->text('products_services')->nullable();
            $table->unsignedInteger('deliveries_count')->default(0);
            $table->unsignedInteger('quality_pass_count')->default(0);
            $table->decimal('quality_score', 8, 2)->default(0);
            $table->unsignedInteger('delivery_ontime_count')->default(0);
            $table->decimal('delivery_score', 8, 2)->default(0);
            $table->unsignedInteger('price_stable_count')->default(0);
            $table->decimal('price_score', 8, 2)->default(0);
            $table->decimal('total_score', 8, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->index(['vendor_evaluation_record_id', 'line_no'], 'ver_lines_line_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_evaluation_record_lines');
        Schema::dropIfExists('vendor_evaluation_records');
    }
};

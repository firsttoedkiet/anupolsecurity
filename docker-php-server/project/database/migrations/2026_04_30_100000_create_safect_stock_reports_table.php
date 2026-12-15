<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('safect_stock_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->unsignedBigInteger('client_id')->index();
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year_be');
            $table->timestamps();
            $table->index(['parent_id', 'client_id', 'year_be', 'month']);
        });

        Schema::create('safect_stock_report_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('safect_stock_report_id')->constrained('safect_stock_reports')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order');
            $table->string('item_key', 64);
            $table->string('item_label', 255);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->integer('opening_stock')->default(0);
            $table->json('daily_quantities')->nullable();
            $table->integer('withdraw_amount')->default(0);
            $table->text('remarks')->nullable();
            $table->integer('total_daily')->default(0);
            $table->integer('closing_balance')->default(0);
            $table->unique(['safect_stock_report_id', 'item_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('safect_stock_report_rows');
        Schema::dropIfExists('safect_stock_reports');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_asset_registers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('company_name', 500);
            $table->string('unit_name', 500);
            $table->date('check_date');
            $table->string('inspector_name', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('unit_asset_register_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('unit_asset_register_id');
            $table->foreign('unit_asset_register_id', 'uar_lines_register_fk')
                ->references('id')
                ->on('unit_asset_registers')
                ->cascadeOnDelete();
            $table->unsignedInteger('line_no')->default(0);
            $table->string('item_name', 2000);
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('qty_normal')->default(0);
            $table->unsignedInteger('qty_damaged')->default(0);
            $table->unsignedInteger('qty_lost')->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->index(['unit_asset_register_id', 'line_no'], 'uar_lines_line_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_asset_register_lines');
        Schema::dropIfExists('unit_asset_registers');
    }
};

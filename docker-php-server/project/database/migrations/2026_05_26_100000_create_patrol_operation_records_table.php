<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrol_operation_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->unsignedTinyInteger('period_month');
            $table->unsignedSmallInteger('period_year_be');
            $table->string('prepared_by_name', 255)->nullable();
            $table->date('prepared_at')->nullable();
            $table->string('prepared_signature', 512)->nullable();
            $table->string('approved_by_name', 255)->nullable();
            $table->date('approved_at')->nullable();
            $table->string('approved_signature', 512)->nullable();
            $table->timestamps();
            $table->index(['parent_id', 'period_year_be', 'period_month'], 'pop_record_parent_period_idx');
        });

        Schema::create('patrol_operation_record_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_operation_record_id')->constrained('patrol_operation_records')->cascadeOnDelete();
            $table->unsignedBigInteger('client_location_id')->nullable()->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('unit_name', 255)->default('');
            $table->json('day_cells')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_operation_record_rows');
        Schema::dropIfExists('patrol_operation_records');
    }
};

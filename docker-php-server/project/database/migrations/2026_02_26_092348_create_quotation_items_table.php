<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('quotation_id');
            $table->string('working_day')->nullable();
            $table->string('working_hours')->nullable();
            $table->string('position')->nullable();
            $table->integer('day_shift_count')->default(0);
            $table->integer('night_shift_count')->default(0);
            $table->integer('total_count')->default(0);
            $table->decimal('price_per_person', 12, 2)->default(0);
            $table->decimal('price_per_month', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('quotation_items');
    }
};

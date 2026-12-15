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
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->string('quotation_prefix_id', 20)->default('');
            $table->unsignedBigInteger('client_id')->default(0);
            $table->date('quotation_date')->nullable();
            $table->string('customer_name')->nullable();
            $table->text('office_address')->nullable();
            $table->text('work_location')->nullable();
            $table->string('email')->nullable();
            $table->string('tax_id')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('location_type')->nullable(); // head_office, branch
            $table->string('branch_detail')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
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
        Schema::dropIfExists('quotations');
    }
};

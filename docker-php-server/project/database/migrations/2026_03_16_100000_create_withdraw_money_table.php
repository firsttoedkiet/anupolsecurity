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
        Schema::create('withdraw_money', function (Blueprint $table) {
            $table->id();
            $table->integer('guard_id');
            $table->decimal('amount', 10, 2)->default(0);
            $table->date('withdraw_date');
            $table->string('tier')->nullable()->comment('new|under_2_months|over_2_months');
            $table->integer('parent_id')->default(0);
            $table->string('status')->default('Pending')->comment('Pending|Approved|Rejected');
            $table->text('notes')->nullable();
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
        Schema::dropIfExists('withdraw_money');
    }
};

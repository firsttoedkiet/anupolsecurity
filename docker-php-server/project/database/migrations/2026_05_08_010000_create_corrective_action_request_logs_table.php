<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('corrective_action_request_logs', function (Blueprint $table) {
            $table->id();
            $table->integer('parent_id')->nullable()->index();
            $table->string('car_no', 128);
            $table->date('car_issue_date');
            $table->string('car_issuer', 255);
            $table->text('details');
            $table->string('car_recipient', 255)->nullable();
            $table->string('department', 255)->nullable();
            $table->date('car_target_closure_date')->nullable();
            $table->boolean('is_closed')->default(false);
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->unique(['parent_id', 'car_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('corrective_action_request_logs');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_satisfaction_forms', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('customer_name', 255)->nullable();
            $table->date('assessment_date')->nullable();
            $table->json('items')->nullable();
            $table->unsignedTinyInteger('total_score')->nullable();
            $table->decimal('satisfaction_rate', 6, 2)->nullable();
            $table->string('grade', 2)->nullable();
            $table->text('suggestions')->nullable();
            $table->text('improvement_details')->nullable();
            $table->string('customer_signature_name', 255)->nullable();
            $table->string('staff_signature_name', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_satisfaction_forms');
    }
};

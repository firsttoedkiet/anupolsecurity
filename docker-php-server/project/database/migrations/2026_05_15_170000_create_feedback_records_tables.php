<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();

            $table->date('received_date')->nullable();
            $table->string('received_time', 32)->nullable();
            $table->string('reporter_name', 255)->nullable();
            $table->string('intake_receiver_name', 255)->nullable();

            $table->text('detail_text')->nullable();

            $table->boolean('consideration_suggestion')->default(false);
            $table->boolean('consideration_complaint')->default(false);
            $table->string('reference_car_no', 128)->nullable();
            $table->string('reviewer_name', 255)->nullable();

            $table->boolean('followup_effective')->default(false);
            $table->boolean('followup_pending')->default(false);
            $table->date('followup_pending_date')->nullable();

            $table->text('implementation_evidence')->nullable();

            $table->string('follower_name', 255)->nullable();
            $table->date('follower_date')->nullable();
            $table->string('approver_name', 255)->nullable();
            $table->date('approver_date')->nullable();

            $table->timestamps();
        });

        Schema::create('feedback_record_measures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feedback_record_id')->constrained('feedback_records')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('measure_description')->nullable();
            $table->string('responsible_person', 255)->nullable();
            $table->date('completion_date')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_record_measures');
        Schema::dropIfExists('feedback_records');
    }
};

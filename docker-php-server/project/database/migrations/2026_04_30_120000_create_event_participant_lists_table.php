<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_participant_lists', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('course_name', 2000);
            $table->date('event_date');
            $table->string('event_time', 255)->nullable();
            $table->string('location', 2000)->nullable();
            $table->string('instructor_name', 500)->nullable();
            $table->boolean('eval_method_exam')->default(false);
            $table->boolean('eval_method_practical')->default(false);
            $table->boolean('eval_method_activity')->default(false);
            $table->text('eval_method_other_detail')->nullable();
            $table->json('participants')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_participant_lists');
    }
};

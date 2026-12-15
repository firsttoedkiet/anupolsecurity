<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('employer_meeting_reports', function (Blueprint $table) {
            $table->id();
            $table->integer('parent_id')->nullable();
            $table->string('department')->nullable();
            $table->date('meeting_date')->nullable();
            $table->string('meeting_time')->nullable();
            $table->string('employer_attendee_1')->nullable();
            $table->string('employer_attendee_2')->nullable();
            $table->string('contractor_attendee_1')->nullable();
            $table->string('contractor_attendee_2')->nullable();
            $table->string('contractor_attendee_3')->nullable();
            $table->text('contractor_request_1')->nullable();
            $table->text('contractor_request_2')->nullable();
            $table->text('contractor_request_3')->nullable();
            $table->integer('prev_followup_day')->nullable();
            $table->integer('prev_followup_month')->nullable();
            $table->integer('prev_followup_year')->nullable();
            $table->text('prev_followup_1')->nullable();
            $table->text('prev_followup_2')->nullable();
            $table->text('prev_followup_3')->nullable();
            $table->string('employer_signature_name')->nullable();
            $table->string('contractor_signature_name')->nullable();
            $table->timestamps();
        });

        Schema::create('employer_meeting_report_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employer_meeting_report_id')->constrained()->onDelete('cascade');
            $table->integer('sort_order')->default(0);
            $table->text('problem')->nullable();
            $table->text('follow_up')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('employer_meeting_report_items');
        Schema::dropIfExists('employer_meeting_reports');
    }
};

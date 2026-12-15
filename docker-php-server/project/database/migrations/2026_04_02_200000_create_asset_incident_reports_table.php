<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_incident_reports', function (Blueprint $table) {
            $table->id();
            $table->integer('parent_id')->nullable()->index();
            $table->date('report_date')->nullable();
            $table->string('incident_location')->nullable();
            $table->date('incident_date')->nullable();
            $table->string('incident_time', 32)->nullable();
            $table->date('notification_received_date')->nullable();
            $table->string('notification_received_time', 32)->nullable();
            $table->unsignedInteger('lost_items_count')->nullable();
            $table->text('assets_description')->nullable();
            $table->decimal('total_amount', 15, 2)->nullable();
            $table->string('total_amount_thai_words')->nullable();
            $table->string('victim_name')->nullable();
            $table->string('victim_phone', 64)->nullable();
            $table->string('case_officer_name')->nullable();
            $table->string('case_officer_phone', 64)->nullable();
            $table->json('related_persons')->nullable();
            $table->boolean('evidence_daily_report')->default(false);
            $table->boolean('evidence_special_report')->default(false);
            $table->boolean('evidence_patrol_report')->default(false);
            $table->boolean('evidence_entry_exit_log')->default(false);
            $table->boolean('evidence_incident_map')->default(false);
            $table->boolean('evidence_photos')->default(false);
            $table->boolean('evidence_cctv')->default(false);
            $table->boolean('evidence_other')->default(false);
            $table->text('evidence_other_detail')->nullable();
            $table->text('preliminary_summary')->nullable();
            $table->string('reporter_display_name')->nullable();
            $table->string('reporter_signature_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_incident_reports');
    }
};

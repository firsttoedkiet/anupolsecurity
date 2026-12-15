<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('measure_risk_levels', function (Blueprint $table) {
            $table->id();
            $table->integer('parent_id')->nullable();
            $table->string('organization_name')->nullable()->comment('ชื่อหน่วยงาน');
            $table->date('survey_date')->nullable()->comment('สำรวจวันที่');
            $table->string('surveyor_name')->nullable()->comment('ผู้สำรวจ');
            $table->decimal('total_score', 10, 2)->nullable()->comment('คะแนนรวม');
            $table->decimal('risk_percentage', 10, 2)->nullable()->comment('ความเสี่ยงเปอร์เซ็นต์');
            $table->string('signed_attachment')->nullable()->comment('ไฟล์ที่แนบกลับ');
            $table->timestamps();
        });

        Schema::create('measure_risk_level_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('measure_risk_level_id')->constrained()->onDelete('cascade');
            $table->integer('sort_order')->default(0);
            $table->integer('topic_group')->default(1)->comment('กลุ่มหัวข้อ 1-5');
            $table->string('topic_number')->nullable()->comment('หัวข้อย่อย เช่น 1.1');
            $table->string('topic_label')->nullable()->comment('ชื่อหัวข้อ');
            $table->string('item_type')->nullable()->comment('ประเภท');
            $table->integer('score')->nullable()->comment('คะแนน 0-10');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('measure_risk_level_entries');
        Schema::dropIfExists('measure_risk_levels');
    }
};

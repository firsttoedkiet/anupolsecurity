<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('third_party_records', function (Blueprint $table) {
            $table->id();
            $table->integer('parent_id')->nullable();
            $table->date('record_date')->nullable();
            $table->string('title')->nullable()->comment('หัวข้อเอกสาร');
            $table->string('signed_attachment')->nullable()->comment('ไฟล์ที่แนบกลับ');
            $table->timestamps();
        });

        Schema::create('third_party_record_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('third_party_record_id')->constrained()->onDelete('cascade');
            $table->integer('sort_order')->default(0);
            $table->date('entry_date')->nullable()->comment('วัน เดือน ปี');
            $table->string('full_name')->nullable()->comment('ชื่อ-นามสกุล');
            $table->string('id_card')->nullable()->comment('หมายเลขบัตรประชาชน');
            $table->string('vehicle_type')->nullable()->comment('1=รถยนต์ 2=จักรยานยนต์');
            $table->string('vehicle_brand')->nullable()->comment('ยี่ห้อ');
            $table->string('vehicle_plate')->nullable()->comment('ทะเบียน');
            $table->string('vehicle_color')->nullable()->comment('สี');
            $table->string('time_in')->nullable()->comment('เวลาเข้า');
            $table->string('time_out')->nullable()->comment('เวลาออก');
            $table->text('purpose')->nullable()->comment('วัตถุประสงค์ที่ติดต่อ');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('third_party_record_entries');
        Schema::dropIfExists('third_party_records');
    }
};

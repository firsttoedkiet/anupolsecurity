<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('contract_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('name', 255)->nullable()->comment('ชื่อเทมเพลต');
            $table->text('contract_clause_2_1')->nullable()->comment('ข้อ 2.1 เวลาทำงานปกติ');
            $table->text('contract_clause_2_2')->nullable()->comment('ข้อ 2.2 เวลาพัก');
            $table->text('contract_clause_2_3')->nullable()->comment('ข้อ 2.3 ทำงานล่วงเวลา');
            $table->text('contract_clause_2_4')->nullable()->comment('ข้อ 2.4 วันทำงาน');
            $table->text('contract_clause_2_5')->nullable()->comment('ข้อ 2.5 วันหยุด');
            $table->text('contract_clause3_transfer')->nullable()->comment('ข้อ 3 กรณีหน่วยงานประจำขอเปลี่ยนตัวลูกจ้าง');
            $table->longText('contract_clause_closing')->nullable()->comment('เงื่อนไขปิดท้ายสัญญา');
            $table->longText('contract')->nullable()->comment('เนื้อหาสัญญาเพิ่มเติม (HTML/CKEditor)');
            $table->boolean('is_default')->default(false)->comment('เป็นเทมเพลตค่าเริ่มต้น');
            $table->timestamps();
        });

        Schema::create('contract_clause_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_setting_id')->constrained('contract_settings')->onDelete('cascade');
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('title', 255)->nullable()->comment('หัวข้อ เช่น ข้อ 4.');
            $table->longText('content')->nullable()->comment('เนื้อหาข้อสัญญา');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('contract_clause_items');
        Schema::dropIfExists('contract_settings');
    }
};

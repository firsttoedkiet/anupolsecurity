<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('contract_users', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->default(0);
            $table->string('title_prefix', 50)->nullable()->comment('นาย/นาง/นางสาว');
            $table->string('position_type', 50)->nullable()->comment('manager/patrol/other/supervisor/security_guard');
            $table->string('position_other')->nullable()->comment('อื่นๆ ระบุ');
            $table->string('unit_name')->nullable()->comment('ประจำหน่วยงาน');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('hourly_rate', 12, 2)->default(0)->comment('บาท/8ชั่วโมง');
            $table->integer('parent_id')->default(0);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('contract_users');
    }
};

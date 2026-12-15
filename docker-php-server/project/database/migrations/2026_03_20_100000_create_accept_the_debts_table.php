<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('accept_the_debts', function (Blueprint $table) {
            $table->id();
            $table->integer('parent_id')->nullable();
            $table->date('document_date')->nullable()->comment('วันที่เอกสาร');
            $table->string('document_no')->nullable()->comment('เลขที่เอกสาร');
            $table->string('debtor_name')->nullable()->comment('ชื่อผู้รับสภาพหนี้');
            $table->decimal('amount', 15, 2)->default(0)->comment('จำนวนเงิน');
            $table->text('description')->nullable()->comment('รายละเอียดหนี้');
            $table->string('attachment')->nullable()->comment('ไฟล์แนบ');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('accept_the_debts');
    }
};

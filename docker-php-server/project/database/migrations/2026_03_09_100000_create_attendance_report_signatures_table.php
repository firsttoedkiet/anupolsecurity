<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('attendance_report_signatures', function (Blueprint $table) {
            $table->id();
            $table->date('date_from');
            $table->date('date_to');
            $table->unsignedBigInteger('client_id')->nullable();
            $table->unsignedBigInteger('guard_id')->nullable();
            $table->string('signed_attachment')->nullable();
            $table->unsignedBigInteger('parent_id');
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('attendance_report_signatures');
    }
};

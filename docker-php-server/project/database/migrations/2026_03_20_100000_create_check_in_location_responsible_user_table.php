<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * คนรับผิดชอบในการตรวจจุดร่วมในจุดนั้น ๆ มีสิทธิ์ดูยอดรวม (เช็คอินกี่คน/ทั้งหมด ไม่เช็คอินกี่คน)
     *
     * @return void
     */
    public function up()
    {
        Schema::create('check_in_location_responsible_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('check_in_location_id');
            $table->unsignedBigInteger('user_id');
            $table->integer('parent_id')->default(0);
            $table->timestamps();

            $table->unique(['check_in_location_id', 'user_id'], 'chkin_loc_responsible_user');
            $table->foreign('check_in_location_id')->references('id')->on('check_in_locations')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('check_in_location_responsible_user');
    }
};

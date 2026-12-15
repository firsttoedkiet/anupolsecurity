<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * ฟอร์มขอใบเสนอราคาจากเว็บไซต์ (WP-Website) — บันทึกผ่าน php/contact.php
     *
     * @return void
     */
    public function up()
    {
        Schema::create('website_quote_requests', function (Blueprint $table) {
            $table->id();
            $table->string('subject', 255);
            $table->string('name', 200);
            $table->string('company_name', 200);
            $table->string('phone', 50);
            $table->string('place_type', 120);
            $table->text('message')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('website_quote_requests');
    }
};

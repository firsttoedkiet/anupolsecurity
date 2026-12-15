<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reserve_money', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->default(0);
            $table->string('type', 20); // general, fuel
            $table->string('requester_name');
            $table->date('reserve_date');
            $table->string('transfer_account')->nullable()->comment('โอนเงินเข้าบัญชี');
            $table->string('account_number')->nullable()->comment('เลขที่บัญชี');
            $table->timestamps();
        });

        Schema::create('reserve_money_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('reserve_money_id');
            $table->integer('sort_order')->default(0);
            $table->date('item_date')->nullable()->comment('วันที่สำรองจ่าย');
            $table->string('item_name')->nullable()->comment('รายการ');
            $table->decimal('amount', 12, 2)->default(0)->comment('จำนวนเงิน');
            $table->text('notes')->nullable()->comment('หมายเหตุ');
            $table->string('work_task')->nullable()->comment('รายการปฏิบัติงาน');
            $table->string('origin_district')->nullable()->comment('ตำบลต้นทาง');
            $table->string('destination_district')->nullable()->comment('ตำบลปลายทาง');
            $table->decimal('distance_km', 10, 2)->nullable()->comment('จำนวน กม.');
            $table->string('odometer_photo')->nullable()->comment('รูปถ่ายไมล์ต้นทางและปลายทาง');
            $table->timestamps();

            $table->foreign('reserve_money_id')->references('id')->on('reserve_money')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reserve_money_items');
        Schema::dropIfExists('reserve_money');
    }
};

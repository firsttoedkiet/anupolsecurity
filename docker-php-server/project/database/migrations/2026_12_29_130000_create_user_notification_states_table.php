<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * สถานะอ่าน/ล้างของแจ้งเตือนแยกรายคน เพราะแจ้งเตือนที่ส่งถึงบทบาทมีแถวเดียวใช้ร่วมกันทั้งบทบาท
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_notification_states')) {
            return;
        }

        Schema::create('user_notification_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_notification_id')->constrained('user_notifications')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('cleared_at')->nullable();
            $table->timestamps();

            $table->unique(['user_notification_id', 'user_id'], 'user_notification_states_unique');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notification_states');
    }
};

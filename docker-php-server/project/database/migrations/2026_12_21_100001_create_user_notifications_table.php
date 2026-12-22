<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_notifications')) {
            Schema::create('user_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->default(0);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('role_name', 100)->nullable();
                $table->string('type', 80);
                $table->string('title');
                $table->text('body')->nullable();
                $table->string('action_url')->nullable();
                $table->string('related_type', 120)->nullable();
                $table->unsignedBigInteger('related_id')->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['parent_id', 'user_id', 'read_at'], 'user_notifications_parent_user_read_idx');
                $table->index(['parent_id', 'role_name', 'read_at'], 'user_notifications_parent_role_read_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
    }
};

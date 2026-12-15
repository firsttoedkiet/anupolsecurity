<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('patrol_user_profiles')) {
            return;
        }

        Schema::create('patrol_user_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_id');
            $table->date('date_of_birth')->nullable();
            $table->date('work_start_date')->nullable();
            $table->text('address')->nullable();
            $table->text('personal_history')->nullable();
            $table->string('document')->nullable();
            $table->json('other_documents')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'parent_id']);
            $table->index('parent_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrol_user_profiles');
    }
};

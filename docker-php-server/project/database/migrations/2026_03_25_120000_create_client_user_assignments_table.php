<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_user_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('client_id')->index();
            $table->timestamps();

            $table->unique(['parent_id', 'user_id', 'client_id'], 'client_user_assign_parent_user_client_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_user_assignments');
    }
};

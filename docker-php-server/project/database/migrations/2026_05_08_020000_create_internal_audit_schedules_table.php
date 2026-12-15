<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internal_audit_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('audit_type', 32);
            $table->string('prepared_by', 500)->nullable();
            $table->date('prepared_date')->nullable();
            $table->string('approved_by', 500)->nullable();
            $table->date('approval_date')->nullable();
            $table->json('schedule_rows')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_audit_schedules');
    }
};

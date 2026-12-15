<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_description_signatures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_description_id');
            $table->date('signed_date')->nullable();
            $table->string('signed_attachment');
            $table->string('original_filename')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_description_signatures');
    }
};

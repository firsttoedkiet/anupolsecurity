<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personnel_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->date('request_date')->nullable();
            $table->string('full_name', 255)->nullable();
            $table->string('national_id', 13)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->unsignedSmallInteger('age')->nullable();
            $table->string('father_name', 255)->nullable();
            $table->string('mother_name', 255)->nullable();
            $table->text('current_address')->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 64)->nullable();
            $table->text('purpose_objective')->nullable();
            $table->string('requesting_agency', 500)->nullable();
            $table->string('criminal_record_status', 16)->nullable()->comment('none|has');
            $table->string('printed_name', 255)->nullable();
            $table->string('applicant_signature_image', 512)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personnel_verifications');
    }
};

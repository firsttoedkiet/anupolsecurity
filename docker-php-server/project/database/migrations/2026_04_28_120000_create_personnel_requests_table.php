<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ใบแจ้งขออัตรากำลังคน
     */
    public function up(): void
    {
        Schema::create('personnel_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();

            $table->date('document_date');

            $table->string('requester_first_name', 255);
            $table->string('requester_last_name', 255);
            $table->string('requester_position', 255)->nullable();
            $table->string('requester_department', 500)->nullable();

            $table->unsignedSmallInteger('qty_security_guard_male')->nullable();
            $table->unsignedSmallInteger('qty_security_guard_female')->nullable();

            $table->date('required_date')->nullable();

            $table->text('purpose_1')->nullable();
            $table->text('purpose_2')->nullable();

            $table->text('qualification_1')->nullable();
            $table->text('qualification_2')->nullable();
            $table->text('qualification_3')->nullable();

            $table->text('responsibility_1')->nullable();
            $table->text('responsibility_2')->nullable();
            $table->text('responsibility_3')->nullable();

            $table->text('hr_comment')->nullable();
            $table->text('director_comment')->nullable();

            $table->string('requester_signature', 500)->nullable();
            $table->string('hr_signature', 500)->nullable();
            $table->string('director_signature', 500)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personnel_requests');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_course_id')->constrained('training_courses')->cascadeOnDelete();
            $table->string('assignment_type', 20)->comment('all|users|roles|departments');
            $table->timestamps();

            $table->unique('training_course_id');
        });

        Schema::create('training_assignment_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_assignment_id')->constrained('training_assignments')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->index();
            $table->timestamps();

            $table->unique(['training_assignment_id', 'user_id'], 'ta_user_unique');
        });

        Schema::create('training_assignment_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_assignment_id')->constrained('training_assignments')->cascadeOnDelete();
            $table->unsignedBigInteger('role_id')->index();
            $table->timestamps();

            $table->unique(['training_assignment_id', 'role_id'], 'ta_role_unique');
        });

        Schema::create('training_assignment_departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_assignment_id')->constrained('training_assignments')->cascadeOnDelete();
            $table->string('department_key', 191);
            $table->timestamps();

            $table->unique(['training_assignment_id', 'department_key'], 'ta_dept_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_assignment_departments');
        Schema::dropIfExists('training_assignment_roles');
        Schema::dropIfExists('training_assignment_users');
        Schema::dropIfExists('training_assignments');
    }
};

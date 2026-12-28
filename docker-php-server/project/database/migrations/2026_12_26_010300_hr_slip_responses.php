<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hr_slip_responses', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('parent_id');
            $t->unsignedBigInteger('payroll_id');
            $t->unsignedBigInteger('employee_id');
            $t->string('revision',64);
            $t->string('decision',16);
            $t->string('reason',500)->nullable();
            $t->timestamp('created_at');
            $t->unique(['parent_id','payroll_id','employee_id','revision'],'hr_slip_response_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_slip_responses');
    }
};

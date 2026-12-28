<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('leave_limits', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('parent_id');
            $t->unsignedBigInteger('guard_id');
            $t->unsignedSmallInteger('year');
            $t->string('kind', 32);
            $t->decimal('days', 6, 2);
            $t->unsignedSmallInteger('minutes_per_day');
            $t->unsignedSmallInteger('notice_days');
            $t->boolean('skip_holidays');
            $t->unsignedBigInteger('updated_by');
            $t->timestamp('updated_at');
            $t->unique(['parent_id','guard_id','year','kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_limits');
    }
};

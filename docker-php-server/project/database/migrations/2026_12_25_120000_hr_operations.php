<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hr_records', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('parent_id');
            $t->unsignedBigInteger('employee_id')->nullable();
            $t->unsignedBigInteger('created_by');
            $t->string('kind', 32);
            $t->string('title');
            $t->date('starts');
            $t->date('due')->nullable();
            $t->decimal('amount', 14, 2)->nullable();
            $t->json('details');
            $t->string('state', 32);
            $t->json('history');
            $t->timestamps();
            $t->index(['parent_id','kind','starts']);
            $t->index(['parent_id','employee_id','due']);
        });
        Schema::create('hr_rates', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('parent_id');
            $t->unsignedBigInteger('created_by');
            $t->date('effective');
            $t->decimal('social', 6, 3);
            $t->decimal('tax', 6, 3);
            $t->timestamps();
            $t->unique(['parent_id','effective']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_records');
        Schema::dropIfExists('hr_rates');
    }
};

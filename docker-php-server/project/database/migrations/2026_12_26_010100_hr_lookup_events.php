<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hr_lookup_events', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('parent_id');
            $t->unsignedBigInteger('actor_id');
            $t->json('application_ids');
            $t->timestamp('created_at');
            $t->index(['parent_id','created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_lookup_events');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('hr_rates', function (Blueprint $t) {
            $t->decimal('daily_default',10,2)->nullable();
            $t->decimal('ot_hour_default',10,2)->nullable();
            $t->unsignedSmallInteger('grace_minutes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('hr_rates', fn(Blueprint $t)=>$t->dropColumn(['daily_default','ot_hour_default','grace_minutes']));
    }
};

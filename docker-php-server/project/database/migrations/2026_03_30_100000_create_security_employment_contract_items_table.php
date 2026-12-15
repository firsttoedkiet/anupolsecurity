<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_employment_contract_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('contract_id')->index();
            $table->string('working_hours', 255)->default('07.00-19.00 น. และ 19.00-07.00 น.');
            $table->string('position', 255)->nullable();
            $table->unsignedSmallInteger('day_shift_count')->default(0);
            $table->unsignedSmallInteger('night_shift_count')->default(0);
            $table->unsignedSmallInteger('total_count')->default(0);
            $table->decimal('price_per_person', 15, 2)->default(0);
            $table->decimal('price_per_month', 15, 2)->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('contract_id')
                ->references('id')
                ->on('security_employment_contracts')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_employment_contract_items');
    }
};

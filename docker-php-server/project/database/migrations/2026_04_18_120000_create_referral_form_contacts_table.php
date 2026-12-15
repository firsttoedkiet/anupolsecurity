<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_form_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_form_id')->constrained('referral_forms')->cascadeOnDelete();
            $table->unsignedSmallInteger('line_no')->default(0);
            $table->string('contact_name', 255);
            $table->string('contact_phone', 100);
            $table->timestamps();

            $table->index(['referral_form_id', 'line_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_form_contacts');
    }
};

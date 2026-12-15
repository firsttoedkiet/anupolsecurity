<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_form_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_form_id')->constrained('referral_forms')->cascadeOnDelete();
            $table->unsignedSmallInteger('line_no')->default(0);
            $table->string('item_name', 500);
            $table->string('quantity', 50);
            $table->string('unit', 50);
            $table->timestamps();

            $table->index(['referral_form_id', 'line_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_form_attachments');
    }
};

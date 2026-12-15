<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_registrations', function (Blueprint $table) {
            $table->id();
            $table->integer('parent_id')->nullable()->index();
            $table->string('document_type', 32);
            $table->string('other_type_label')->nullable();
            $table->string('document_code')->nullable();
            $table->string('title');
            $table->string('revision_no', 64)->nullable();
            $table->date('revision_date')->nullable();
            $table->date('effective_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_registrations');
    }
};

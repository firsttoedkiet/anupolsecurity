<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_checklist_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_checklist_id')->constrained('audit_checklists')->cascadeOnDelete();
            $table->foreignId('audit_checklist_question_id')->nullable()->constrained('audit_checklist_questions')->nullOnDelete();
            $table->string('snapshot_section', 500);
            $table->string('snapshot_code', 64);
            $table->text('snapshot_text');
            $table->unsignedInteger('snapshot_sort_order')->default(0);
            $table->string('result', 8)->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_checklist_responses');
    }
};

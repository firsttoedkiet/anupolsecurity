<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('document_sequences')) {
            Schema::create('document_sequences', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->default(0);
                $table->string('doc_type', 80);
                $table->string('prefix', 40);
                $table->string('period_key', 20);
                $table->unsignedBigInteger('last_number')->default(0);
                $table->timestamps();

                $table->unique(['parent_id', 'doc_type', 'period_key'], 'document_sequences_unique_key');
            });
        }

        if (!Schema::hasTable('document_revisions')) {
            Schema::create('document_revisions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->default(0);
                $table->string('document_type', 120);
                $table->unsignedBigInteger('document_id');
                $table->unsignedInteger('revision_no')->default(1);
                $table->enum('action', ['revise', 'void']);
                $table->unsignedBigInteger('original_document_id')->nullable();
                $table->text('reason')->nullable();
                $table->unsignedBigInteger('acted_by')->nullable();
                $table->timestamp('acted_at')->nullable();
                $table->timestamps();

                $table->index(['parent_id', 'document_type', 'document_id'], 'document_revisions_doc_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_revisions');
        Schema::dropIfExists('document_sequences');
    }
};

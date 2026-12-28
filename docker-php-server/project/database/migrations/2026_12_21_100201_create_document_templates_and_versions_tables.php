<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('document_templates')) {
            Schema::create('document_templates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->index();
                $table->string('doc_type', 40)->index(); // quotation | contract | company_profile
                $table->string('name', 255);
                $table->unsignedBigInteger('legacy_contract_setting_id')->nullable()->index();
                $table->unsignedBigInteger('current_version_id')->nullable()->index();
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('document_template_versions')) {
            Schema::create('document_template_versions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('document_template_id')
                    ->constrained('document_templates')
                    ->cascadeOnDelete();
                $table->unsignedInteger('version_no');
                $table->string('file_path', 500)->nullable();
                $table->longText('body_html')->nullable();
                $table->text('change_note')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['document_template_id', 'version_no'], 'doc_tpl_ver_unique');
            });
        }

        if (Schema::hasTable('quotations') && !Schema::hasColumn('quotations', 'company_profile_version_id')) {
            Schema::table('quotations', function (Blueprint $table) {
                $table->unsignedBigInteger('company_profile_version_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('quotations') && Schema::hasColumn('quotations', 'company_profile_version_id')) {
            Schema::table('quotations', function (Blueprint $table) {
                $table->dropIndex(['company_profile_version_id']);
                $table->dropColumn('company_profile_version_id');
            });
        }

        Schema::dropIfExists('document_template_versions');
        Schema::dropIfExists('document_templates');
    }
};

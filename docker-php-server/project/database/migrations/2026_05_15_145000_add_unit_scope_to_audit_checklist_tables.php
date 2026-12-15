<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_checklist_questions', function (Blueprint $table) {
            $table->string('unit_scope', 64)->default('general')->after('parent_id')->index();
        });

        Schema::table('audit_checklists', function (Blueprint $table) {
            $table->string('question_unit_scope', 64)->default('general')->after('parent_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('audit_checklists', function (Blueprint $table) {
            $table->dropColumn('question_unit_scope');
        });

        Schema::table('audit_checklist_questions', function (Blueprint $table) {
            $table->dropColumn('unit_scope');
        });
    }
};

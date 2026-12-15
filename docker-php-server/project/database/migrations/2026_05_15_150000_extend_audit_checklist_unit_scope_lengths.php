<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('audit_checklist_questions') || ! Schema::hasTable('audit_checklists')) {
            return;
        }

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `audit_checklist_questions` MODIFY `unit_scope` VARCHAR(191) NOT NULL DEFAULT \'general\'');
            DB::statement('ALTER TABLE `audit_checklists` MODIFY `question_unit_scope` VARCHAR(191) NOT NULL DEFAULT \'general\'');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('audit_checklist_questions') || ! Schema::hasTable('audit_checklists')) {
            return;
        }

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `audit_checklist_questions` MODIFY `unit_scope` VARCHAR(64) NOT NULL DEFAULT \'general\'');
            DB::statement('ALTER TABLE `audit_checklists` MODIFY `question_unit_scope` VARCHAR(64) NOT NULL DEFAULT \'general\'');
        }
    }
};

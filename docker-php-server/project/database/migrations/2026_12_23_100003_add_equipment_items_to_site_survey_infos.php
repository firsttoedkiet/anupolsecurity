<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('site_survey_infos') && !Schema::hasColumn('site_survey_infos', 'equipment_items')) {
            Schema::table('site_survey_infos', function (Blueprint $table) {
                $table->json('equipment_items')->nullable()->after('equipment_notes');
            });
        }
    }

    public function down(): void
    {
        // Keep column safely.
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patrol_work_assignment_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patrol_work_assignment_id')
                ->constrained('patrol_work_assignments')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('client_location_id')->index();
            $table->unique(
                ['patrol_work_assignment_id', 'client_location_id'],
                'pwa_sites_assignment_location_unique'
            );
        });

        Schema::table('patrol_work_assignments', function (Blueprint $table) {
            $table->boolean('applies_to_all_sites')->default(false)->after('user_id');
        });

        foreach (DB::table('patrol_work_assignments')->orderBy('id')->cursor() as $row) {
            DB::table('patrol_work_assignment_sites')->insert([
                'patrol_work_assignment_id' => $row->id,
                'client_location_id' => $row->client_location_id,
            ]);
        }

        Schema::table('patrol_work_assignments', function (Blueprint $table) {
            $table->dropColumn('client_location_id');
        });
    }

    public function down(): void
    {
        Schema::table('patrol_work_assignments', function (Blueprint $table) {
            $table->unsignedBigInteger('client_location_id')->nullable()->index()->after('user_id');
        });

        foreach (DB::table('patrol_work_assignments')->orderBy('id')->cursor() as $row) {
            $first = DB::table('patrol_work_assignment_sites')
                ->where('patrol_work_assignment_id', $row->id)
                ->orderBy('id')
                ->value('client_location_id');
            DB::table('patrol_work_assignments')
                ->where('id', $row->id)
                ->update(['client_location_id' => $first]);
        }

        Schema::table('patrol_work_assignments', function (Blueprint $table) {
            $table->dropColumn('applies_to_all_sites');
        });

        Schema::dropIfExists('patrol_work_assignment_sites');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->string('vehicle_type_other')->nullable()->after('vehicle_type');
            $table->string('driving_license_type_other')->nullable()->after('driving_license_type');
            $table->text('chronic_disease_detail')->nullable()->after('chronic_disease');
            $table->text('drug_use_detail')->nullable()->after('drug_use');
            $table->string('alcohol_consumption_detail')->nullable()->after('alcohol_consumption');
            $table->string('smoking_detail')->nullable()->after('smoking');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropColumn([
                'vehicle_type_other',
                'driving_license_type_other',
                'chronic_disease_detail',
                'drug_use_detail',
                'alcohol_consumption_detail',
                'smoking_detail'
            ]);
        });
    }
};

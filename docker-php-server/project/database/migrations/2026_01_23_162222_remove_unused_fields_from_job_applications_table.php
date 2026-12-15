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
            // ลบฟิลด์ Section 14 และ 15
            $table->dropColumn([
                'skills',
                'resume',
                'cover_letter',
                'notes',
                'applicant_signature',
                'applicant_name_print',
                'recruiter_signature',
            ]);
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
            // Restore fields if needed
            $table->text('skills')->nullable()->after('work_experiences');
            $table->string('resume')->nullable()->after('skills');
            $table->string('cover_letter')->nullable()->after('resume');
            $table->text('notes')->nullable()->after('cover_letter');
            $table->string('applicant_signature')->nullable()->after('application_channel_other');
            $table->string('applicant_name_print')->nullable()->after('applicant_signature');
            $table->string('recruiter_signature')->nullable()->after('applicant_name_print');
        });
    }
};

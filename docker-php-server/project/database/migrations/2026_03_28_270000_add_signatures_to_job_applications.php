<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->string('sign_recruiter')->nullable()->after('other_documents');
            $table->string('sign_applicant')->nullable()->after('sign_recruiter');
        });
    }

    public function down(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropColumn(['sign_recruiter', 'sign_applicant']);
        });
    }
};

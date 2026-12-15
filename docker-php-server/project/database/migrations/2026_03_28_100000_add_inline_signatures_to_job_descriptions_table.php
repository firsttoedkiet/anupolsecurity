<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_descriptions', function (Blueprint $table) {
            $table->string('prepared_signature')->nullable()->after('acknowledged_by_name');
            $table->string('reviewed_signature')->nullable()->after('prepared_signature');
            $table->string('approved_signature')->nullable()->after('reviewed_signature');
            $table->string('acknowledged_signature')->nullable()->after('approved_signature');
        });
    }

    public function down(): void
    {
        Schema::table('job_descriptions', function (Blueprint $table) {
            $table->dropColumn([
                'prepared_signature',
                'reviewed_signature',
                'approved_signature',
                'acknowledged_signature',
            ]);
        });
    }
};

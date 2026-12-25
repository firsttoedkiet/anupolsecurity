<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->string('rehire_review', 30)->nullable();
            $table->unsignedBigInteger('rehire_review_by')->nullable();
            $table->timestamp('rehire_review_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('job_applications', fn (Blueprint $table) => $table->dropColumn(['rehire_review','rehire_review_by','rehire_review_at']));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_selections', function (Blueprint $table) {
            $table->string('fax', 80)->nullable()->after('phone');
            $table->string('social_fb_line', 255)->nullable()->after('fax');
            $table->string('score_grade', 64)->nullable()->after('social_fb_line');
        });
    }

    public function down(): void
    {
        Schema::table('vendor_selections', function (Blueprint $table) {
            $table->dropColumn(['fax', 'social_fb_line', 'score_grade']);
        });
    }
};

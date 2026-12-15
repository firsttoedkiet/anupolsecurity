<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('spot_checks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('guard_id');
            $table->unsignedBigInteger('attendance_id')->nullable();
            $table->unsignedBigInteger('client_location_id');
            $table->unsignedTinyInteger('sub_site_index');
            $table->dateTime('checked_at');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->timestamps();

            $table->index(['guard_id', 'checked_at']);
            $table->index(['client_location_id', 'sub_site_index', 'checked_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spot_checks');
    }
};

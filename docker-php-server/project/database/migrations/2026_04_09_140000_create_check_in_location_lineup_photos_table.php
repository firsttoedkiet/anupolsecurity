<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('check_in_location_lineup_photos', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('parent_id')->default(0);
            $table->foreignId('check_in_location_id')->constrained('check_in_locations')->cascadeOnDelete();
            $table->date('check_in_date');
            $table->foreignId('uploaded_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('photo_path', 512);
            $table->timestamps();

            $table->unique(['check_in_location_id', 'check_in_date'], 'chkin_lineup_photo_loc_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('check_in_location_lineup_photos');
    }
};

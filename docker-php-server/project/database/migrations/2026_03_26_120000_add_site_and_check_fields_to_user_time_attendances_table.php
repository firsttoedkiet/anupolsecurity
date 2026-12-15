<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_time_attendances', function (Blueprint $table) {
            $table->unsignedBigInteger('client_id')->nullable()->after('user_id')->index();
            $table->unsignedBigInteger('location')->nullable()->after('client_id')->index();
            $table->string('check_in_photo')->nullable()->after('notes');
            $table->decimal('check_in_latitude', 10, 7)->nullable()->after('check_in_photo');
            $table->decimal('check_in_longitude', 10, 7)->nullable()->after('check_in_latitude');
            $table->string('check_out_photo')->nullable()->after('check_in_longitude');
            $table->decimal('check_out_latitude', 10, 7)->nullable()->after('check_out_photo');
            $table->decimal('check_out_longitude', 10, 7)->nullable()->after('check_out_latitude');
        });
    }

    public function down(): void
    {
        Schema::table('user_time_attendances', function (Blueprint $table) {
            $table->dropColumn([
                'client_id',
                'location',
                'check_in_photo',
                'check_in_latitude',
                'check_in_longitude',
                'check_out_photo',
                'check_out_latitude',
                'check_out_longitude',
            ]);
        });
    }
};

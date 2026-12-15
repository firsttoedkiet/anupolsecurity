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
        Schema::table('guards', function (Blueprint $table) {
            $table->string('name_prefix', 50)->nullable()->after('tax_id');
            $table->string('first_name', 100)->nullable()->after('name_prefix');
            $table->string('middle_name', 100)->nullable()->after('first_name');
            $table->string('last_name', 100)->nullable()->after('middle_name');
            $table->string('address_no', 50)->nullable()->after('address');
            $table->string('address_moo', 50)->nullable()->after('address_no');
            $table->string('address_soi', 100)->nullable()->after('address_moo');
            $table->string('address_road', 100)->nullable()->after('address_soi');
            $table->string('subdistrict', 100)->nullable()->after('address_road');
            $table->string('district', 100)->nullable()->after('subdistrict');
            $table->string('province', 100)->nullable()->after('district');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guards', function (Blueprint $table) {
            $table->dropColumn([
                'name_prefix',
                'first_name',
                'middle_name',
                'last_name',
                'address_no',
                'address_moo',
                'address_soi',
                'address_road',
                'subdistrict',
                'district',
                'province',
            ]);
        });
    }
};

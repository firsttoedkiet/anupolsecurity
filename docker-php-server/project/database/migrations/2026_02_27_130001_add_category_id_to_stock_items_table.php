<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('stock_items', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->nullable()->after('equipment_code');
        });

        // Map old category to new category_id (by name)
        $map = [
            'uniform' => 'Uniform',
            'personal_equipment' => 'Equipment',
            'accessory_equipment' => 'Equipment',
            'duty_equipment' => 'Equipment',
        ];

        foreach ($map as $oldCat => $newName) {
            $category = DB::table('stock_categories')->where('name', $newName)->first();
            if ($category) {
                DB::table('stock_items')->where('category', $oldCat)->update(['category_id' => $category->id]);
            }
        }

        // For any remaining, use Equipment
        $equipment = DB::table('stock_categories')->where('name', 'Equipment')->first();
        if ($equipment) {
            DB::table('stock_items')->whereNull('category_id')->update(['category_id' => $equipment->id]);
        }

        Schema::table('stock_items', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }

    public function down()
    {
        Schema::table('stock_items', function (Blueprint $table) {
            $table->dropColumn('category_id');
            $table->string('category')->default('accessory_equipment');
        });
    }
};

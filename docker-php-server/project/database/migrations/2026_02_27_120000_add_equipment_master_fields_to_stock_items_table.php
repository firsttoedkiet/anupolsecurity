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
            $table->string('equipment_code', 50)->nullable()->after('id');
            $table->string('type')->default('reusable')->after('category'); // reusable, consumable
            $table->string('brand_model')->nullable()->after('description');
            $table->string('color')->nullable()->after('size');
        });

        // Migrate old category values
        DB::table('stock_items')->where('category', 'equipment')->update(['category' => 'accessory_equipment']);

        // Generate equipment_code for existing rows
        $items = DB::table('stock_items')->orderBy('parent_id')->orderBy('id')->get();
        $counters = [];
        foreach ($items as $item) {
            $parentId = $item->parent_id ?? 0;
            $counters[$parentId] = ($counters[$parentId] ?? 0) + 1;
            $code = 'EQ-' . str_pad((string) $counters[$parentId], 4, '0', STR_PAD_LEFT);
            DB::table('stock_items')->where('id', $item->id)->update(['equipment_code' => $code]);
        }

        Schema::table('stock_items', function (Blueprint $table) {
            $table->unique(['parent_id', 'equipment_code']);
        });
    }

    public function down()
    {
        Schema::table('stock_items', function (Blueprint $table) {
            $table->dropUnique(['parent_id', 'equipment_code']);
        });
        Schema::table('stock_items', function (Blueprint $table) {
            $table->dropColumn(['equipment_code', 'type', 'brand_model', 'color']);
        });
    }
};

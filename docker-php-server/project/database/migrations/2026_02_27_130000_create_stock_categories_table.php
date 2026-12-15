<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('stock_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->integer('parent_id')->nullable();
            $table->boolean('show_size')->default(false);
            $table->timestamps();
        });

        $defaults = [
            ['name' => 'Uniform', 'name_en' => 'Uniform', 'description' => 'ยูนิฟอร์ม', 'sort_order' => 1, 'show_size' => true, 'parent_id' => 0],
            ['name' => 'Equipment', 'name_en' => 'Equipment', 'description' => 'อุปกรณ์ทั่วไป', 'sort_order' => 2, 'show_size' => false, 'parent_id' => 0],
            ['name' => 'Weapon-like', 'name_en' => 'Weapon-like', 'description' => 'กระบอง, สเปรย์พริกไทย', 'sort_order' => 3, 'show_size' => false, 'parent_id' => 0],
            ['name' => 'Electronic', 'name_en' => 'Electronic', 'description' => 'วิทยุ, Body Cam', 'sort_order' => 4, 'show_size' => false, 'parent_id' => 0],
        ];

        foreach ($defaults as $row) {
            $row['created_at'] = now();
            $row['updated_at'] = now();
            DB::table('stock_categories')->insert($row);
        }
    }

    public function down()
    {
        Schema::dropIfExists('stock_categories');
    }
};
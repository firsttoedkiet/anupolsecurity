<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ข้อ #18 และ #20: รอบวางบิล หมายเหตุส่งต่อ และช่วงเวลาจัดงาน */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['quotations', 'security_employment_contracts'] as $name) {
            $columns = [
                'billing_cycle' => fn (Blueprint $t) => $t->string('billing_cycle', 30)->nullable(),
                'billing_day' => fn (Blueprint $t) => $t->unsignedTinyInteger('billing_day')->nullable(),
                'billing_condition' => fn (Blueprint $t) => $t->string('billing_condition', 255)->nullable(),
                'operational_notes' => fn (Blueprint $t) => $t->text('operational_notes')->nullable(),
                'event_start_date' => fn (Blueprint $t) => $t->date('event_start_date')->nullable()->index(),
                'event_end_date' => fn (Blueprint $t) => $t->date('event_end_date')->nullable(),
            ];
            if ($name === 'quotations') {
                $columns['is_annual_event'] = fn (Blueprint $t) => $t->boolean('is_annual_event')->default(false);
            }
            $missing = array_filter($columns, fn ($column) => !Schema::hasColumn($name, $column), ARRAY_FILTER_USE_KEY);
            if ($missing !== []) {
                Schema::table($name, function (Blueprint $table) use ($missing) {
                    foreach ($missing as $add) {
                        $add($table);
                    }
                });
            }
        }
    }

    public function down(): void
    {
        // ไม่ถอยโครงสร้าง เพื่อไม่ให้ข้อมูลรอบวางบิลที่บันทึกแล้วหาย
    }
};

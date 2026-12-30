<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ข้อ #19: ส่วนลดจากผู้บริหารหลังใบเสนอราคาอนุมัติแล้ว */
return new class extends Migration
{
    public function up(): void
    {
        $discount = [
            'discount_type' => fn (Blueprint $t) => $t->string('discount_type', 20)->default('none'),
            'discount_value' => fn (Blueprint $t) => $t->decimal('discount_value', 12, 2)->default(0),
            'discount_amount' => fn (Blueprint $t) => $t->decimal('discount_amount', 12, 2)->default(0),
            'discount_reason' => fn (Blueprint $t) => $t->text('discount_reason')->nullable(),
        ];

        $this->addMissing('quotations', $discount + [
            'discount_apply_mode' => fn (Blueprint $t) => $t->string('discount_apply_mode', 20)->default('before_vat'),
            // อัตราภาษีที่ใช้ตอนให้ส่วนลด ว่าง = ใช้อัตราปัจจุบันจาก config
            'vat_rate' => fn (Blueprint $t) => $t->decimal('vat_rate', 5, 4)->nullable(),
            'discount_applied_by' => fn (Blueprint $t) => $t->unsignedBigInteger('discount_applied_by')->nullable(),
            'discount_applied_at' => fn (Blueprint $t) => $t->timestamp('discount_applied_at')->nullable(),
        ]);
        $this->addMissing('security_employment_contracts', $discount + [
            'subtotal_before_discount' => fn (Blueprint $t) => $t->decimal('subtotal_before_discount', 12, 2)->nullable(),
        ]);
    }

    private function addMissing(string $name, array $columns): void
    {
        $missing = array_filter($columns, fn ($column) => !Schema::hasColumn($name, $column), ARRAY_FILTER_USE_KEY);
        if ($missing !== []) {
            Schema::table($name, function (Blueprint $table) use ($missing) {
                foreach ($missing as $add) {
                    $add($table);
                }
            });
        }
    }

    public function down(): void
    {
        // ไม่ถอยโครงสร้าง เพื่อไม่ให้ประวัติส่วนลดหาย
    }
};

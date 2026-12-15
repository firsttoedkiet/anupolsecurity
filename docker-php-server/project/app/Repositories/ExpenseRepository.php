<?php

namespace App\Repositories;

use App\Models\Expense;
use App\Models\WithdrawMoney;

class ExpenseRepository
{
    public const WITHDRAW_EXPENSE_TITLE = 'เบิกเงิน';
    public const WITHDRAW_RENT_EXPENSE_TITLE = 'เบิกค่าห้องเช่า';
    public const WITHDRAW_MTS_SALARY_EXPENSE_TITLE = 'เงินเบิกเงินเดือน มทส.';
    public const WITHDRAW_FUEL_EXPENSE_TITLE = 'เบิกค่าน้ำมัน';
    public const PURCHASE_ORDER_EXPENSE_TITLE = 'ใบสั่งซื้อ';

    /** หัวข้อ manual สำหรับงบกำไรขาดทุน — ค่าแรงงานทางตรง / เบี้ยเลี้ยงจราจร (ต้องตรงกับ Expense.title) */
    public const MAID_WAGE_EXPENSE_TITLE = 'ค่าแรง แม่บ้าน';

    public const TRAFFIC_ALLOWANCE_EXPENSE_TITLE = 'ค่าเบี้ยเลี้ยงจราจร';

    /** หัวข้อ expense เดิมที่สะท้อนยอดจาก payroll (ไม่บันทึกใหม่แล้ว) — ตัดออกจากงบดำเนินงาน */
    public const PAYROLL_MIRROR_EXPENSE_TITLE_LEGACY = 'เงินเดือน';

    public const PAYROLL_MIRROR_EXPENSE_TITLE_COMBINED = 'ค่าแรง รปภ. / พนักงาน';
    public const RESERVE_GENERAL_EXPENSE_TITLE = 'สำรองเบิกเงินทั่วไป';
    public const RESERVE_FUEL_EXPENSE_TITLE = 'สำรองเบิกเงินค่าน้ำมัน';

    /**
     * หัวข้อ expense ที่ผูกกับประเภทการเบิก (เมื่ออนุมัติ)
     */
    public static function expenseTitleForWithdrawalType(?string $withdrawalType): string
    {
        return match ($withdrawalType) {
            WithdrawMoney::TYPE_RENT_WITHDRAW => self::WITHDRAW_RENT_EXPENSE_TITLE,
            WithdrawMoney::TYPE_MTS_SALARY => self::WITHDRAW_MTS_SALARY_EXPENSE_TITLE,
            WithdrawMoney::TYPE_FUEL_WITHDRAW => self::WITHDRAW_FUEL_EXPENSE_TITLE,
            default => self::WITHDRAW_EXPENSE_TITLE,
        };
    }

    /**
     * @return list<string>
     */
    public static function suggestedManualExpenseTitles(): array
    {
        return [
            self::WITHDRAW_EXPENSE_TITLE,
            self::WITHDRAW_RENT_EXPENSE_TITLE,
            self::WITHDRAW_MTS_SALARY_EXPENSE_TITLE,
            self::WITHDRAW_FUEL_EXPENSE_TITLE,
            self::PURCHASE_ORDER_EXPENSE_TITLE,
            self::MAID_WAGE_EXPENSE_TITLE,
            self::TRAFFIC_ALLOWANCE_EXPENSE_TITLE,
            self::RESERVE_GENERAL_EXPENSE_TITLE,
            self::RESERVE_FUEL_EXPENSE_TITLE,
        ];
    }

    /**
     * อัปเดตหรือสร้างรายการ expense สำหรับเบิกเงินที่อนุมัติ
     * - วันเดียวกัน: อัปเดตยอดเดิม (บวกเพิ่ม)
     * - คนละวัน: สร้างรายการใหม่
     */
    public function updateOrCreateWithdrawExpense(int $parentId, string $date, float $amountToAdd): Expense
    {
        return $this->updateOrCreateExpenseByTitle($parentId, $date, $amountToAdd, self::WITHDRAW_EXPENSE_TITLE);
    }

    /**
     * อัปเดตหรือสร้างรายการ expense สำหรับใบสั่งซื้อที่อนุมัติ
     * - วันเดียวกัน: อัปเดตยอดเดิม (บวกเพิ่ม)
     * - คนละวัน: สร้างรายการใหม่
     */
    public function updateOrCreatePurchaseOrderExpense(int $parentId, string $date, float $amountToAdd): Expense
    {
        return $this->updateOrCreateExpenseByTitle($parentId, $date, $amountToAdd, self::PURCHASE_ORDER_EXPENSE_TITLE);
    }

    /**
     * อัปเดตหรือสร้างรายการ expense สำหรับสำรองเบิกเงินทั่วไปที่อนุมัติ
     * - วันเดียวกัน: อัปเดตยอดเดิม (บวกเพิ่ม)
     * - คนละวัน: บันทึกใหม่
     */
    public function updateOrCreateReserveGeneralExpense(int $parentId, string $date, float $amountToAdd): Expense
    {
        return $this->updateOrCreateExpenseByTitle($parentId, $date, $amountToAdd, self::RESERVE_GENERAL_EXPENSE_TITLE);
    }

    /**
     * อัปเดตหรือสร้างรายการ expense สำหรับสำรองเบิกเงินค่าน้ำมันที่อนุมัติ
     * - วันเดียวกัน: อัปเดตยอดเดิม (บวกเพิ่ม)
     * - คนละวัน: บันทึกใหม่
     */
    public function updateOrCreateReserveFuelExpense(int $parentId, string $date, float $amountToAdd): Expense
    {
        return $this->updateOrCreateExpenseByTitle($parentId, $date, $amountToAdd, self::RESERVE_FUEL_EXPENSE_TITLE);
    }

    /**
     * หัวข้อ expense ที่เคยสะท้อนยอด payroll — ไม่ใช้ในงบกำไรขาดทุน (ค่าแรงดึงจาก pay_rolls) แต่ต้องไม่ให้ไปโผล่ในค่าใช้จ่ายดำเนินงาน
     *
     * @return list<string>
     */
    public static function payrollExpenseTitles(): array
    {
        return [
            self::PAYROLL_MIRROR_EXPENSE_TITLE_LEGACY,
            self::PAYROLL_MIRROR_EXPENSE_TITLE_COMBINED,
        ];
    }

    /**
     * อัปเดตหรือสร้างรายการ expense ตาม title
     * - วันเดียวกัน: อัปเดตยอดเดิม (บวกเพิ่ม)
     * - คนละวัน: สร้างรายการใหม่
     */
    public function updateOrCreateExpenseByTitle(int $parentId, string $date, float $amountToAdd, string $title): Expense
    {
        $expense = Expense::where('parent_id', $parentId)
            ->where('date', $date)
            ->where('title', $title)
            ->first();

        if ($expense) {
            $expense->amount = (float) $expense->amount + $amountToAdd;
            $expense->save();

            return $expense;
        }

        return Expense::create([
            'parent_id' => $parentId,
            'title' => $title,
            'date' => $date,
            'amount' => $amountToAdd,
            'notes' => null,
        ]);
    }

    /**
     * หักยอด expense รายการ «เบิกเงิน» ตามวัน (ใช้เมื่อลบรายการเบิกที่อนุมัติแล้ว)
     */
    public function subtractWithdrawExpense(int $parentId, string $date, float $amountToSubtract): void
    {
        $this->subtractExpenseByTitle($parentId, $date, $amountToSubtract, self::WITHDRAW_EXPENSE_TITLE);
    }

    /**
     * หักยอด expense รายการ «ใบสั่งซื้อ» ตามวัน (ใช้เมื่อลบใบสั่งซื้อที่ส่งแล้ว)
     */
    public function subtractPurchaseOrderExpense(int $parentId, string $date, float $amountToSubtract): void
    {
        $this->subtractExpenseByTitle($parentId, $date, $amountToSubtract, self::PURCHASE_ORDER_EXPENSE_TITLE);
    }

    /**
     * หักยอด expense หมวด «สำรองเบิกเงินทั่วไป» ตามวัน (ใช้เมื่อลบรายการสำรองที่อนุมัติแล้ว)
     */
    public function subtractReserveGeneralExpense(int $parentId, string $date, float $amountToSubtract): void
    {
        $this->subtractExpenseByTitle($parentId, $date, $amountToSubtract, self::RESERVE_GENERAL_EXPENSE_TITLE);
    }

    /**
     * หักยอด expense หมวด «สำรองเบิกเงินค่าน้ำมัน» ตามวัน (ใช้เมื่อลบรายการสำรองที่อนุมัติแล้ว)
     */
    public function subtractReserveFuelExpense(int $parentId, string $date, float $amountToSubtract): void
    {
        $this->subtractExpenseByTitle($parentId, $date, $amountToSubtract, self::RESERVE_FUEL_EXPENSE_TITLE);
    }

    /**
     * หักยอด expense ตาม title และวัน — ถ้าเหลือ ≤ 0 จะลบแถว
     */
    public function subtractExpenseByTitle(int $parentId, string $date, float $amountToSubtract, string $title): void
    {
        if ($amountToSubtract <= 0) {
            return;
        }

        $expense = Expense::where('parent_id', $parentId)
            ->where('date', $date)
            ->where('title', $title)
            ->first();

        if ($expense === null) {
            return;
        }

        $newAmount = round((float) $expense->amount - $amountToSubtract, 2);
        if ($newAmount <= 0.0001) {
            $expense->delete();
        } else {
            $expense->amount = $newAmount;
            $expense->save();
        }
    }
}

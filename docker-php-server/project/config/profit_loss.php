<?php

use App\Repositories\ExpenseRepository;

/**
 * แมปบรรทัดงบกำไรขาดทุนกับหัวข้อ Expense.title (เทียบสตริงตรงตัว)
 * เติม expense_titles ให้ตรงกับข้อมูลที่บัญชีกรอกในระบบ
 *
 * source types ใน direct_labor_rows:
 * - pay_roll_guard : ค่าแรง รปภ. จากตาราง pay_rolls สถานะ Paid (หน้า payroll รปภ.)
 * - pay_roll_user : ค่าแรงพนักงาน สนง. จาก pay_rolls สถานะ Paid (หน้า user payroll)
 * - pay_roll_guard_unpaid : เงินเดือนตกค้าง รปภ. — pay_rolls สถานะ Unpaid (หน้า payroll)
 * - pay_roll_user_unpaid : เงินเดือนตกค้าง พนักงาน — pay_rolls สถานะ Unpaid (หน้า user payroll)
 * - expense : รวมยอดตาม expense_titles (ตรงกับหัวข้อที่กรอกในโมดูลค่าใช้จ่าย / datalist)
 *
 * source types ใน other_revenue_rows:
 * - payroll_withdraw_deduction : ยอดหักเงินเบิกในงวดเงินเดือน (PayRoll Paid, end_date ในเดือน) — เหมือนที่สลิปหักจากเงินเดือน
 * - payroll_stock_requisition_deduction : ยอดหักใบเบิกพัสดุในงวดเดียวกัน
 * - payroll_accept_the_debt_deduction : ยอดหักรับสภาพหนี้ (งวดผ่อน) ในงวดเดียวกัน
 * - expense (หรือไม่ระบุ source) : รวมตาม expense_titles
 *
 * รายการ expense ชื่อ «เงินเดือน» หรือ «ค่าแรง รปภ. / พนักงาน» (ข้อมูลเก่า) จะถูกตัดออกจากมาตราค่าใช้จ่ายดำเนินงาน — ค่าแรงในงบใช้เฉพาะยอดจาก pay_rolls ตามบรรทัดด้านบน
 *
 * ค่าใช้จ่ายในการดำเนินงาน: เฉพาะ Expense ที่เหลือ (ตาม title จริง)
 */
return [

    'other_revenue_rows' => [
        [
            'source' => 'payroll_withdraw_deduction',
            'label_key' => 'profit_loss.other_rev_withdraw_remain',
        ],
        [
            'source' => 'payroll_stock_requisition_deduction',
            'label_key' => 'profit_loss.other_rev_equipment_remain',
        ],
        [
            'source' => 'payroll_accept_the_debt_deduction',
            'label_key' => 'profit_loss.other_rev_accept_the_debt_remain',
        ],
    ],

    'direct_labor_rows' => [
        [
            'source' => 'pay_roll_guard',
            'label_key' => 'profit_loss.direct_guard_wage',
            'expense_titles' => [],
        ],
        [
            'source' => 'pay_roll_user',
            'label_key' => 'profit_loss.office_staff_wage',
            'expense_titles' => [],
        ],
        [
            'source' => 'expense',
            'label_key' => 'profit_loss.direct_maid_wage',
            'expense_titles' => [
                ExpenseRepository::MAID_WAGE_EXPENSE_TITLE,
            ],
        ],
        [
            'source' => 'pay_roll_guard_unpaid',
            'label_key' => 'profit_loss.direct_salary_arrears_guard',
            'expense_titles' => [],
        ],
        [
            'source' => 'pay_roll_user_unpaid',
            'label_key' => 'profit_loss.direct_salary_arrears_staff',
            'expense_titles' => [],
        ],
        [
            'source' => 'expense',
            'label_key' => 'profit_loss.direct_traffic_allowance',
            'expense_titles' => [
                ExpenseRepository::TRAFFIC_ALLOWANCE_EXPENSE_TITLE,
            ],
        ],
    ],
];

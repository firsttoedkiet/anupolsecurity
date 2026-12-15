<?php

namespace App\Services;

use App\Models\Guard;
use App\Models\PayRoll;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class Pnd3Service
{
    /** อัตราภาษี (4 2) - ค่าจ้างรับทำงานให้ 3% */
    public const WITHHOLDING_RATE = 3.00;

    /**
     * รูปแบบตัวเลขภงด.3: ทศนิยม 2 ตำแหน่ง ไม่มีเครื่องหมายคั่นหลักพัน (เช่น 3.00, 15000.00, 450.00)
     */
    private static function formatPnd3Number(float $value): string
    {
        return number_format($value, 2, '.', '');
    }

    /**
     * ดึงข้อมูลสำหรับ Export ภงด.3 ตามปีและเดือน
     */
    public function getDataForExport(int $parentId, ?int $year = null, ?int $month = null): Collection
    {
        $year = $year ?? (int) date('Y');
        $month = $month ?? (int) date('m');

        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $payrolls = PayRoll::where('parent_id', $parentId)
            ->whereBetween('start_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->get();

        $rows = collect();
        $seq = 1;

        foreach ($payrolls as $payroll) {
            $guard = Guard::where('user_id', $payroll->guard_id)->first();
            if (! (bool) optional($guard)->deduct_withholding_tax) {
                continue;
            }

            $salaryData = $payroll->SalaryData();

            $grossSalary = (float) preg_replace('/[^0-9.]/', '', $salaryData['total_salary'] ?? '0');
            $otPay = (float) ($salaryData['ot_pay'] ?? 0);
            $totalLateFine = (float) ($salaryData['total_late_fine'] ?? 0);

            $taxableBase = max(0, $grossSalary + $otPay - $totalLateFine);
            $withheldTax = round($taxableBase * (self::WITHHOLDING_RATE / 100), 2);

            $rows->push([
                'seq' => $seq++,
                'tax_id' => $guard?->tax_id ?? '',
                'branch' => '0000',
                'name_prefix' => $guard?->name_prefix ?? '',
                'first_name' => ($guard && trim($guard->first_name ?? '') !== '') ? $guard->first_name : (optional($payroll->userData)->name ?? ''),
                'middle_name' => $guard?->middle_name ?? '',
                'last_name' => $guard?->last_name ?? '',
                'address_no' => $guard?->address_no ?? '',
                'address_moo' => $guard?->address_moo ?? '',
                'address_soi' => $guard?->address_soi ?? '',
                'address_road' => $guard?->address_road ?? '',
                'subdistrict' => $guard?->subdistrict ?? '',
                'district' => $guard?->district ?? '',
                'province' => $guard?->province ?? '',
                'zip_code' => $guard?->zip_code ?? '',
                'payment_date' => $endDate->format('d/m/Y'),
                'income_type' => 'ค่าจ้างรับทำงานให้',
                'tax_rate_4_2' => self::formatPnd3Number(self::WITHHOLDING_RATE),
                'tax_rate_15_2' => self::formatPnd3Number($taxableBase),
                'withheld_amount' => self::formatPnd3Number($withheldTax),
                'condition' => '1',
            ]);
        }

        return $rows;
    }

    /**
     * ดึงรายการปีที่มีข้อมูล Payroll
     */
    public function getAvailableYears(int $parentId): array
    {
        return PayRoll::where('parent_id', $parentId)
            ->selectRaw('DISTINCT YEAR(start_date) as year')
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->toArray();
    }
}

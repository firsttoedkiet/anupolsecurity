<?php

namespace App\Repositories;

use App\Models\Expense;
use App\Models\PayRoll;
use App\Models\Receipt;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ProfitLossRepository
{
    /**
     * @return Collection<int, Receipt>
     */
    public function receiptsCompletedInPeriod(int $parentId, Carbon $start, Carbon $end): Collection
    {
        return Receipt::query()
            ->where('parent_id', $parentId)
            ->where('status', Receipt::STATUS_COMPLETED)
            ->whereBetween('receipt_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('receipt_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<string, float> title => sum amount
     */
    public function expenseAmountsByTitle(int $parentId, Carbon $start, Carbon $end): array
    {
        $rows = Expense::query()
            ->where('parent_id', $parentId)
            ->whereNotNull('date')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('title, SUM(amount) as total')
            ->groupBy('title')
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $title = (string) ($row->title ?? '');
            $out[$title] = round((float) $row->total, 2);
        }

        return $out;
    }

    /**
     * ยอดเงินเดือนสุทธิจากบัญชีรปภ. (หน้า payroll) — pay_rolls สถานะ Paid, payroll_kind guard หรือ null
     */
    public function sumPayRollGuardNet(int $parentId, Carbon $start, Carbon $end): float
    {
        $sum = PayRoll::query()
            ->where('parent_id', $parentId)
            ->where('status', 'Paid')
            ->where(function ($q) {
                $q->where('payroll_kind', 'guard')->orWhereNull('payroll_kind');
            })
            ->whereDate('end_date', '>=', $start->toDateString())
            ->whereDate('end_date', '<=', $end->toDateString())
            ->get()
            ->sum(fn ($p) => (float) ($p->salary ?? 0));

        return round((float) $sum, 2);
    }

    /**
     * ยอดเงินเดือนสุทธิจากบัญชีพนักงาน (หน้า user payroll) — pay_rolls สถานะ Paid, payroll_kind = user
     */
    public function sumPayRollUserNet(int $parentId, Carbon $start, Carbon $end): float
    {
        $sum = PayRoll::query()
            ->where('parent_id', $parentId)
            ->where('status', 'Paid')
            ->where('payroll_kind', 'user')
            ->whereDate('end_date', '>=', $start->toDateString())
            ->whereDate('end_date', '<=', $end->toDateString())
            ->get()
            ->sum(fn ($p) => (float) ($p->salary ?? 0));

        return round((float) $sum, 2);
    }

    /**
     * ยอดตกค้าง (ยังไม่จ่าย) บัญชีรปภ. — pay_rolls สถานะ Unpaid, payroll_kind guard หรือ null, end_date ในรอบงบ
     */
    public function sumPayRollGuardUnpaidNet(int $parentId, Carbon $start, Carbon $end): float
    {
        $sum = PayRoll::query()
            ->where('parent_id', $parentId)
            ->where('status', 'Unpaid')
            ->where(function ($q) {
                $q->where('payroll_kind', 'guard')->orWhereNull('payroll_kind');
            })
            ->whereDate('end_date', '>=', $start->toDateString())
            ->whereDate('end_date', '<=', $end->toDateString())
            ->get()
            ->sum(fn ($p) => (float) ($p->salary ?? 0));

        return round((float) $sum, 2);
    }

    /**
     * ยอดตกค้าง (ยังไม่จ่าย) บัญชีพนักงาน — pay_rolls สถานะ Unpaid, payroll_kind = user, end_date ในรอบงบ
     */
    public function sumPayRollUserUnpaidNet(int $parentId, Carbon $start, Carbon $end): float
    {
        $sum = PayRoll::query()
            ->where('parent_id', $parentId)
            ->where('status', 'Unpaid')
            ->where('payroll_kind', 'user')
            ->whereDate('end_date', '>=', $start->toDateString())
            ->whereDate('end_date', '<=', $end->toDateString())
            ->get()
            ->sum(fn ($p) => (float) ($p->salary ?? 0));

        return round((float) $sum, 2);
    }

    /**
     * บัญชีเงินเดือนที่จ่ายแล้ว (รปภ. และ user payroll) โดย end_date อยู่ในรอบงบ
     *
     * @return Collection<int, PayRoll>
     */
    public function paidPayrollsEndingInPeriod(int $parentId, Carbon $start, Carbon $end): Collection
    {
        return PayRoll::query()
            ->where('parent_id', $parentId)
            ->where('status', 'Paid')
            ->whereDate('end_date', '>=', $start->toDateString())
            ->whereDate('end_date', '<=', $end->toDateString())
            ->orderBy('id')
            ->get();
    }

    /**
     * รวมยอดหักจากเงินเดือนประเภทเบิกเงิน (ตาม PayRoll::getWithdrawDeductions) ในงวดที่จ่ายแล้วและสิ้นงวดในเดือนรายงาน
     */
    public function sumWithdrawDeductionsFromPaidPayrolls(int $parentId, Carbon $start, Carbon $end): float
    {
        $total = 0.0;
        foreach ($this->paidPayrollsEndingInPeriod($parentId, $start, $end) as $payroll) {
            $total += (float) ($payroll->getWithdrawDeductions()['total'] ?? 0);
        }

        return round($total, 2);
    }

    /**
     * รวมยอดหักจากเงินเดือนจากใบเบิกพัสดุ (ตาม PayRoll::getStockRequisitionDeductions) ในงวดที่จ่ายแล้วและสิ้นงวดในเดือนรายงาน
     */
    public function sumStockRequisitionDeductionsFromPaidPayrolls(int $parentId, Carbon $start, Carbon $end): float
    {
        $total = 0.0;
        foreach ($this->paidPayrollsEndingInPeriod($parentId, $start, $end) as $payroll) {
            $total += (float) ($payroll->getStockRequisitionDeductions()['total'] ?? 0);
        }

        return round($total, 2);
    }

    /**
     * รวมยอดหักจากเงินเดือนจากงวดรับสภาพหนี้ (ตาม PayRoll::getAcceptTheDebtDeductions) ในงวดที่จ่ายแล้วและสิ้นงวดในเดือนรายงาน
     */
    public function sumAcceptTheDebtDeductionsFromPaidPayrolls(int $parentId, Carbon $start, Carbon $end): float
    {
        $total = 0.0;
        foreach ($this->paidPayrollsEndingInPeriod($parentId, $start, $end) as $payroll) {
            $total += (float) ($payroll->getAcceptTheDebtDeductions()['total'] ?? 0);
        }

        return round($total, 2);
    }
}

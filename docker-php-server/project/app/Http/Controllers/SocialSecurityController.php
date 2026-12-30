<?php

namespace App\Http\Controllers;

use App\Models\Guard;
use App\Models\PayRoll;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Http\Request;

class SocialSecurityController extends Controller
{
    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage pnd3')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();

        $year    = $request->filled('year')     ? (int) $request->year     : null;
        $month   = $request->filled('month')    ? (int) $request->month    : null;
        $guardId = $request->filled('guard_id') ? (int) $request->guard_id : null;

        $guards = Guard::with('users')->where('parent_id', $pid)
            ->where('deduct_social_security', true)
            ->orderBy('first_name')
            ->get();

        $currentYear = (int) date('Y');
        $years = PayRoll::where('parent_id', $pid)
            ->selectRaw('DISTINCT YEAR(start_date) as y')
            ->orderByRaw('y DESC')
            ->pluck('y')
            ->map(fn($v) => (int) $v)
            ->toArray();
        if (empty($years)) {
            $years = range($currentYear, $currentYear - 2);
        }

        $months = [
            1  => 'มกราคม',
            2  => 'กุมภาพันธ์',
            3  => 'มีนาคม',
            4  => 'เมษายน',
            5  => 'พฤษภาคม',
            6  => 'มิถุนายน',
            7  => 'กรกฎาคม',
            8  => 'สิงหาคม',
            9  => 'กันยายน',
            10 => 'ตุลาคม',
            11 => 'พฤศจิกายน',
            12 => 'ธันวาคม',
        ];

        $searched = $request->has('year');
        $records = $searched
            ? $this->buildRecords($pid, $year, $month, $guardId, $months)
            : collect();

        return view('social-security.index', compact('guards', 'years', 'months', 'year', 'month', 'guardId', 'records', 'searched'));
    }

    public function export(Request $request)
    {
        if (!\Auth::user()->can('manage pnd3')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();

        $year = $request->filled('year') ? (int) $request->year : null;
        $month = $request->filled('month') ? (int) $request->month : null;
        $guardId = $request->filled('guard_id') ? (int) $request->guard_id : null;

        // คำนวณเงินเดือนใหม่ทีละใบ ถ้าไม่เลือกปีจะคิดทั้งประวัติจนหมดเวลา
        if (! $year && ! $guardId) {
            return redirect()->back()->with('error', __('กรุณาเลือกปี แล้วกดค้นหาก่อนส่งออก'));
        }
        @set_time_limit(180);

        $months = [
            1  => 'มกราคม',
            2  => 'กุมภาพันธ์',
            3  => 'มีนาคม',
            4  => 'เมษายน',
            5  => 'พฤษภาคม',
            6  => 'มิถุนายน',
            7  => 'กรกฎาคม',
            8  => 'สิงหาคม',
            9  => 'กันยายน',
            10 => 'ตุลาคม',
            11 => 'พฤศจิกายน',
            12 => 'ธันวาคม',
        ];

        $rows = $this->buildRecords($pid, $year, $month, $guardId, $months);

        $yearText = $year ?: 'all';
        $monthText = $month ? str_pad((string) $month, 2, '0', STR_PAD_LEFT) : 'all';
        $filename = 'social-security_' . $yearText . '-' . $monthText . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ];

        return response()->streamDownload(function () use ($rows) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, ['เลขบัตรประชาชน', 'คำนำหน้า', 'ชื่อ', 'สกุล', 'ค่าจ้าง', 'เงินสมทบ']);

            foreach ($rows->values() as $row) {
                $taxId = preg_replace('/\D+/', '', (string) ($row['tax_id'] ?? ''));
                $taxIdForExcel = $taxId !== '' ? '="' . $taxId . '"' : '';

                fputcsv($output, [
                    $taxIdForExcel,
                    $row['name_prefix'],
                    $row['first_name'],
                    $row['last_name'],
                    number_format((float) $row['wage'], 2, '.', ''),
                    number_format((float) $row['contribution'], 2, '.', ''),
                ]);
            }

            fclose($output);
        }, $filename, $headers);
    }

    private function buildRecords(int $pid, ?int $year, ?int $month, ?int $guardId, array $months): Collection
    {
        $guardsQuery = Guard::with('users')->where('parent_id', $pid)
            ->where('deduct_social_security', true)
            ->orderBy('first_name');
        if ($guardId) {
            $guardsQuery->where('user_id', $guardId);
        }
        $guards = $guardsQuery->get();

        $query = PayRoll::where('parent_id', $pid);

        if ($year && $month) {
            $start = Carbon::create($year, $month, 1)->startOfMonth()->format('Y-m-d');
            $end = Carbon::create($year, $month, 1)->endOfMonth()->format('Y-m-d');
            $query->whereBetween('start_date', [$start, $end]);
        } elseif ($year) {
            $query->whereYear('start_date', $year);
        } elseif ($month) {
            $query->whereMonth('start_date', $month);
        }

        if ($guardId) {
            $query->where('guard_id', $guardId);
        }

        $payrollMap = $query->with('UserData')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get()
            ->unique('guard_id')
            ->keyBy('guard_id');

        return $guards->map(function ($guard) use ($months, $payrollMap) {
            $payroll = $payrollMap->get((int) $guard->user_id);
            $nameParts = $this->resolveNameParts($guard);

            $wage = 0.0;
            $contribution = 0.0;
            $payrollYear = null;
            $payrollMonth = null;
            $payrollMonthName = '';

            if ($payroll) {
                $salaryData = $payroll->SalaryData();
                $grossSalary = (float) preg_replace('/[^0-9.]/', '', $salaryData['total_salary'] ?? '0');
                $lateFine = (float) ($salaryData['total_late_fine'] ?? 0);
                $socialSecurityBase = max(0, $grossSalary - $lateFine);

                $wage = $socialSecurityBase;

                if ($socialSecurityBase <= 1650) {
                    $contribution = 83;
                } elseif ($socialSecurityBase >= 17500) {
                    $contribution = 875;
                } else {
                    $contribution = round($socialSecurityBase * 0.05, 2);
                }
                $startCarbon = Carbon::parse($payroll->start_date);
                $payrollYear = (int) $startCarbon->year;
                $payrollMonth = (int) $startCarbon->month;
                $payrollMonthName = $months[(int) $startCarbon->month] ?? '';
            }

            return [
                'payroll' => $payroll,
                'guard' => $guard,
                'year' => $payrollYear,
                'month' => $payrollMonth,
                'month_name' => $payrollMonthName,
                'tax_id' => $guard->tax_id ?? '',
                'name_prefix' => $nameParts['name_prefix'],
                'first_name' => $nameParts['first_name'],
                'last_name' => $nameParts['last_name'],
                'wage' => $wage,
                'contribution' => $contribution,
            ];
        });
    }

    private function resolveNameParts(Guard $guard): array
    {
        $namePrefix = trim((string) ($guard->name_prefix ?? ''));
        $firstName = trim((string) ($guard->first_name ?? ''));
        $lastName = trim((string) ($guard->last_name ?? ''));

        if ($firstName !== '' || $lastName !== '') {
            return [
                'name_prefix' => $namePrefix,
                'first_name' => $firstName,
                'last_name' => $lastName,
            ];
        }

        $fullName = trim((string) ($guard->users?->name ?? ''));
        if ($fullName === '') {
            return [
                'name_prefix' => $namePrefix,
                'first_name' => $firstName,
                'last_name' => $lastName,
            ];
        }

        $parts = preg_split('/\s+/u', $fullName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (empty($parts)) {
            return [
                'name_prefix' => $namePrefix,
                'first_name' => $fullName,
                'last_name' => $lastName,
            ];
        }

        $knownPrefixes = array_keys(Guard::$namePrefixes);
        if ($namePrefix === '' && in_array($parts[0], $knownPrefixes, true)) {
            $namePrefix = array_shift($parts) ?: '';
        }

        $firstName = $parts[0] ?? '';
        $lastName = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '';

        return [
            'name_prefix' => $namePrefix,
            'first_name' => $firstName,
            'last_name' => $lastName,
        ];
    }
}

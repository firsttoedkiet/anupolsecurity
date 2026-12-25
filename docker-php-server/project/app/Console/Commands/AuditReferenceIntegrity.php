<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * TOR SYS-01 — ขั้นที่ 0: สแกนความสอดคล้องของรหัส/การอ้างอิงข้ามตาราง (READ-ONLY)
 *
 * ตรวจ 3 อย่างบนฐานข้อมูลจริง โดย ไม่เขียนอะไรเลย:
 *  1) PROBE  — คอลัมน์ชื่อ client_id/guard_id/user_id ของแต่ละตาราง ค่าจริงชี้ไป
 *              ตารางไหน (users.id / clients.id / clients.client_id / guards.id)
 *              วัดจาก % ค่าที่ join เจอ — ใช้กับ DB production copy ได้เลย
 *  2) DUP    — employee_code แบบ free-text ซ้ำภายใน tenant เดียว
 *              และ code ที่ใช้จริงแต่ไม่มีในทะเบียน permanent_employee_registers
 *  3) ORPHAN — ค่าอ้างอิงที่ไม่ match เป้าหมายหลักแม้แต่แถวเดียว (ข้อมูลกำพร้า)
 *
 * ใช้งาน: php artisan sys:audit-references [--sample=200] [--details]
 */
class AuditReferenceIntegrity extends Command
{
    protected $signature = 'sys:audit-references
                            {--sample=200 : จำนวนค่า distinct ที่สุ่มตรวจต่อคอลัมน์}
                            {--details : แสดงตัวอย่างแถวที่ซ้ำ/กำพร้า}';

    protected $description = 'TOR SYS-01: สแกนว่า client_id/guard_id/employee_code แต่ละตารางชี้ไปที่ใดจริง + หา code ซ้ำ/กำพร้า (read-only)';

    /** คอลัมน์ที่ควรเป็น FK อ้าง entity — (ตาราง, คอลัมน์) */
    private const REF_PROBES = [
        // กลุ่ม int(11) เก่า — ต้องพิสูจน์ว่าชี้ users.id หรือ clients.client_id
        ['client_locations', 'client_id'],
        ['incidents', 'client_id'],
        ['invoices', 'client_id'],
        ['invoice_new', 'client_id'],
        ['receipts', 'client_id'],
        // กลุ่ม bigint ใหม่
        ['asset_incident_reports', 'client_id'],
        ['attendance_report_signatures', 'client_id'],
        ['client_user_assignments', 'client_id'],
        ['credit_note_tax_invoices', 'client_id'],
        ['guard_inspection_reports', 'client_id'],
        ['patrol_operation_plan_rows', 'client_id'],
        ['personnel_requests', 'client_id'],
        ['quotations', 'client_id'],
        ['safect_stock_reports', 'client_id'],
        ['satisfaction_assessments', 'client_id'],
        ['security_employment_contracts', 'client_id'],
        ['site_survey_infos', 'client_id'],
        ['user_time_attendances', 'client_id'],
        ['wage_rate_agreements', 'client_id'],
        // guard anchor — guard_id ของแต่ละตารางชี้ guards.id หรือ users.id
        ['accept_the_debts', 'guard_id'],
        ['attendances', 'guard_id'],
        ['attendance_report_signatures', 'guard_id'],
        ['daily_incident_reports', 'guard_id'],
        ['schedulings', 'replaced_guard_id'],
        ['incidents', 'guard_id'],
        ['leaves', 'guard_id'],
        ['pay_rolls', 'guard_id'],
        ['schedulings', 'guard_id'],
        ['spot_checks', 'guard_id'],
        ['withdraw_money', 'guard_id'],
        ['withdraw_money_report_signatures', 'guard_id'],
        // employee anchors ใหม่
        ['permanent_employee_registers', 'client_user_id'],
        ['referral_form_employees', 'employee_user_id'],
        ['resignation_forms', 'employee_user_id'],
    ];

    /** employee_code free-text ที่ต้องเช็คซ้ำ/เช็คทะเบียน (referral_* ถูก drop คอลัมน์นี้ไปแล้ว 2026-04-19) */
    private const CODE_COLUMNS = [
        ['accept_the_debts', 'employee_code'],
        ['employee_performance_forms', 'employee_code'],
        ['leaves', 'employee_code'],
        ['resignation_forms', 'employee_code'],
        ['disciplinary_actions', 'accused_employee_code'],
    ];

    public function handle(): int
    {
        $sample = max(1, (int) $this->option('sample'));

        $this->info('=== SYS-01 audit (read-only) — db: ' . DB::connection()->getDatabaseName() . ' ===');

        $findings = [
            'probe' => $this->probeTargets($sample),
            'dup' => $this->duplicateCodes(),
            'orphan' => $this->orphanCodes(),
        ];

        $this->newLine();
        $this->warn('สรุปจำนวนประเด็น:');
        $this->table(
            ['รายการ', 'จำนวน'],
            [
                ['คอลัมน์อ้างอิงที่เป้าหมายไม่ชัด (probe ≠100%)', count($findings['probe']['ambiguous'])],
                ['คอลัมน์อ้างอิงที่ไม่ match เป้าหมายหลัก (ต้องดู ORPHAN)', count($findings['probe']['unmatched'])],
                ['code ซ้ำภายใน tenant เดียว (ไม่รวมทะเบียนพนักงาน)', count($findings['dup']['within'])],
                ['ทะเบียนพนักงาน (registers) มี code ซ้ำ — บล็อก unique', $findings['dup']['registry']],
                ['code ใช้จริงแต่ไม่มีในทะเบียน', count($findings['orphan'])],
            ]
        );

        if ($this->option('details')) {
            $this->line('ตัวอย่างรายละเอียด (สูงสุด 10 รายการ/หมวด):');
            foreach ($findings['dup']['rows'] as $r) {
                $this->line('  DUP  ' . $r);
            }
            foreach (array_slice($findings['orphan'], 0, 10) as $t) {
                $this->line('  MISSING  ' . $t);
            }
        }

        return self::SUCCESS; // ขั้น 0 ไม่ fail build — เป็นรายงานเชิงสำรวจ
    }

    /**
     * สำหรับแต่ละ (table,col): สุ่มค่า distinct แล้ว join กับทุกเป้าหมายที่เป็นไปได้
     * รายงาน % ที่ match ต่อเป้าหมาย เพื่อตัดสิน semantic จากข้อมูลจริง
     */
    private function probeTargets(int $sample): array
    {
        $targets = [
            'users.id' => ['users', 'id'],
            'clients.id' => ['clients', 'id'],
            'clients.client_id' => ['clients', 'client_id'],
            'guards.id' => ['guards', 'id'],
            'guards.guard_id' => ['guards', 'guard_id'],
        ];

        $ambiguous = [];
        $unmatched = [];
        $rows = [];

        foreach (self::REF_PROBES as [$table, $col]) {
            if (! $this->tableHas($table, $col)) {
                $rows[] = [$table . '.' . $col, '-', 'ไม่พบคอลัมน์ใน schema นี้', '—'];

                continue;
            }

            $values = DB::table($table)
                ->whereNotNull($col)->distinct()->limit($sample)->orderBy($col)->pluck($col)->all();
            $n = count($values);
            if ($n === 0) {
                $rows[] = [$table . '.' . $col, 0, 'ตารางว่าง/เป็น null ทั้งหมด', '—'];

                continue;
            }

            $match = [];
            $best = ['name' => '-', 'count' => 0];
            foreach ($targets as $label => [$tTable, $tCol]) {
                if (! $this->tableExists($tTable)) {
                    continue;
                }
                $found = DB::table($table)->distinct()
                    ->whereIn($col, $values)
                    ->whereIn(DB::raw("`$table`.`$col`"), function ($q) use ($tTable, $tCol) {
                        $q->select($tCol)->from($tTable);
                    })->count(DB::raw("`$table`.`$col`"));
                $match[$label] = $found;
                if ($found > $best['count']) {
                    $best = ['name' => $label, 'count' => $found];
                }
            }

            $pct = fn ($c) => round($c / $n * 100);
            $summary = collect($match)->filter()->map(fn ($c, $l) => "$l " . $pct($c) . '%')->implode(' · ');
            $fullHits = array_keys($match, $n, true);
            if ($summary === '') {
                $summary = 'ไม่ match เป้าหมายใดเลย (0%)';
                $unmatched[] = "$table.$col ($n ค่า)";
                $verdict = 'ต้องตรวจต่อ';
            } elseif (count($fullHits) > 1) {
                // ค่า id เล็ก overlap กันทุกตาราง — ข้อมูลทดสอบ/น้อยเกินตัดสินไม่ได้
                $verdict = 'คลุมเครือ: match ได้ทั้ง ' . implode(', ', $fullHits);
                $ambiguous[] = "$table.$col → " . $verdict;
            } elseif ($best['count'] < $n) {
                $ambiguous[] = "$table.$col → หลัก: {$best['name']} " . $pct($best['count']) . '%';
                $verdict = 'ต้องตรวจต่อ';
            } else {
                $verdict = 'ชัด: ' . $best['name'];
            }

            $rows[] = [$table . '.' . $col, $n, $summary ?: '—', $verdict];
        }

        $this->newLine();
        $this->info('--- 1) PROBE: ค่าจริงในคอลัมน์อ้างถึงตารางใด ---');
        $this->table(['คอลัมน์', 'n', 'match กับ', 'สรุป'], $rows);

        return ['ambiguous' => $ambiguous, 'unmatched' => $unmatched];
    }

    private function duplicateCodes(): array
    {
        $within = [];
        $rowsOut = [];
        $show = $this->option('details');

        $this->newLine();
        $this->info('--- 2) DUP: employee_code ซ้ำภายใน tenant เดียว ---');

        // ทะเบียนกลาง — ซ้ำที่นี่คือบล็อกการใส่ unique ตรง ๆ
        $registryDup = DB::table('permanent_employee_registers')
            ->selectRaw('parent_id, employee_code, COUNT(*) c')
            ->groupBy('parent_id', 'employee_code')->having('c', '>', 1)->get();
        $this->line('permanent_employee_registers (ทะเบียนกลาง) มี code ซ้ำ: ' . count($registryDup) . ' กลุ่ม');
        foreach ($registryDup as $r) {
            $rowsOut[] = "registers parent={$r->parent_id} code={$r->employee_code} ×{$r->c}";
        }

        foreach (self::CODE_COLUMNS as [$table, $col]) {
            if (! $this->tableHas($table, $col)) {
                continue;
            }
            $parentCol = $this->tableHas($table, 'parent_id') ? 'parent_id' : null;
            $q = DB::table($table)->whereNotNull($col)->where($col, '!=', '');
            $sel = $col . ', COUNT(*) c' . ($parentCol ? ", $parentCol" : '');
            $groups = $parentCol ? [$col, $parentCol] : [$col];
            $dups = $q->selectRaw($sel)->groupBy($groups)->having('c', '>', 1)->orderByDesc('c')->get();
            $within = array_merge($within, array_map(fn ($d) => "$table.$col=" . $d->$col . ' ×' . $d->c, $dups->all()));
            $this->line(sprintf('%-32s %s: %d กลุ่มซ้ำ', $table, $col, count($dups)));
            if ($show) {
                foreach ($dups->take(5) as $d) {
                    $rowsOut[] = "$table code={$d->$col} ×{$d->c}";
                }
            }
        }

        return ['registry' => count($registryDup), 'within' => $within, 'rows' => $rowsOut];
    }

    private function orphanCodes(): array
    {
        $this->newLine();
        $this->info('--- 3) ORPHAN: code ที่ฟอร์มใช้ แต่ไม่มีในทะเบียนพนักงาน ---');

        if (! $this->tableExists('permanent_employee_registers')) {
            $this->line('ไม่มีตาราง permanent_employee_registers — ข้าม');

            return [];
        }

        $missing = [];
        foreach (self::CODE_COLUMNS as [$table, $col]) {
            if (! $this->tableHas($table, $col)) {
                continue;
            }
            $q = DB::table($table)->whereNotNull($col)->where($col, '!=', '');
            if ($this->tableHas($table, 'parent_id')) {
                $q->whereNotExists(function ($sub) use ($table, $col) {
                    $sub->select(DB::raw(1))->from('permanent_employee_registers')
                        ->whereColumn('permanent_employee_registers.employee_code', "$table.$col")
                        ->whereColumn('permanent_employee_registers.parent_id', "$table.parent_id");
                });
            } else {
                $q->whereNotIn($col, function ($sub) {
                    $sub->select('employee_code')->from('permanent_employee_registers');
                });
            }
            $count = (clone $q)->count();
            $distinct = $q->distinct()->count($col);
            if ($count > 0) {
                $missing[] = "$table.$col: $distinct code ไม่อยู่ในทะเบียน ($count แถว)";
            }
            $this->line(sprintf('%-32s ไม่อยู่ในทะเบียน: %d code / %d แถว', $table, $distinct, $count));
        }

        return $missing;
    }

    private array $tableCache = [];

    private function tableExists(string $table): bool
    {
        return $this->tableCache[$table] ??= DB::getSchemaBuilder()->hasTable($table);
    }

    private function tableHas(string $table, string $col): bool
    {
        return $this->tableCache["$table.$col"] ??= ($this->tableExists($table)
            && DB::getSchemaBuilder()->hasColumn($table, $col));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\GeneralSetting;
use App\Models\GeneralSettingShiftNotification;
use App\Models\DutyTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class GeneralSettingsController extends Controller
{
    public function index()
    {
        if (!Gate::allows('manage general settings page')) {
            abort(403, __('Permission denied.'));
        }

        $parentId = parentId();
        $settings = GeneralSetting::getForParent($parentId);
        $dutyTimes = DutyTime::where('parent_id', $parentId)->orderBy('id')->get();
        $shiftNotifications = GeneralSettingShiftNotification::where('parent_id', $parentId)
            ->get()
            ->keyBy('duty_time_id');

        $dutyTimeNotifyDefaults = [];
        foreach ($dutyTimes as $dt) {
            $sn = $shiftNotifications[$dt->id] ?? null;
            if ($sn) {
                $dutyTimeNotifyDefaults[$dt->id] = [
                    'lineup_notify' => $sn->lineup_notify ?? '06:30',
                    'normal_notify' => $sn->normal_notify ?? '06:55',
                    'late_notify' => $sn->late_notify ?? '07:06',
                    'absent_notify' => $sn->absent_notify ?? '07:30',
                ];
            } else {
                $firstFrom = \DB::table('duty_working_times')
                    ->where('duty_time_id', $dt->id)
                    ->whereNotNull('from_time')->where('from_time', '!=', '')->min('from_time');
                $isMorning = !$firstFrom || substr($firstFrom, 0, 5) < '12:00';
                $dutyTimeNotifyDefaults[$dt->id] = [
                    'lineup_notify' => $isMorning ? ($settings['shift_morning_lineup_notify'] ?? '06:30') : ($settings['shift_night_lineup_notify'] ?? '18:30'),
                    'normal_notify' => $isMorning ? ($settings['shift_morning_normal_notify'] ?? '06:55') : ($settings['shift_night_normal_notify'] ?? '18:55'),
                    'late_notify' => $isMorning ? ($settings['shift_morning_late_notify'] ?? '07:06') : ($settings['shift_night_late_notify'] ?? '19:06'),
                    'absent_notify' => $isMorning ? ($settings['shift_morning_absent_notify'] ?? '07:30') : ($settings['shift_night_absent_notify'] ?? '19:30'),
                ];
            }
        }

        // TOR SYS-05b: ตำแหน่งที่ต้องทำงานวันหยุด — decode ให้ blade ใช้ตรง ๆ
        $holidayWorkPositions = \App\Support\HolidayPolicy::normalizeWorkPositions(
            is_string($settings['holiday_work_positions'] ?? null)
                ? (array) (json_decode((string) $settings['holiday_work_positions'], true) ?: [])
                : []
        );

        // TOR SYS-02.8: ตำแหน่งที่ต้องบังคับ 2FA — ตัวเลือก role ของบริษัท (รวม role กลาง parent 0)
        // บทบาทเจ้าของสร้างไว้ใต้ผู้ดูแลแพลตฟอร์ม จึงไม่อยู่ในรายการของบริษัท ต้องเพิ่มเอง
        $twofaRoleOptions = \Spatie\Permission\Models\Role::query()
            ->where('guard_name', 'web')
            ->where(function ($query) use ($parentId) {
                $query->where('parent_id', $parentId)->orWhere('parent_id', 0);
            })
            ->orderBy('name')
            ->pluck('name')
            ->prepend('owner')
            ->unique()
            ->values()
            ->all();

        return view('general-settings.index', compact('settings', 'dutyTimes', 'shiftNotifications', 'dutyTimeNotifyDefaults', 'holidayWorkPositions', 'twofaRoleOptions'));
    }

    public function store(Request $request)
    {
        if (!Gate::allows('manage general settings page')) {
            abort(403, __('Permission denied.'));
        }

        $parentId = parentId();
        $fillable = (new GeneralSetting)->getFillable();
        // คอลัมน์ JSON catalog ตั้งตรงไม่ได้ — ให้ผ่าน *_rows ด้านล่างเท่านั้น (กัน POST ค่ามั่วเข้า DB)
        $catalogKeys = ['leave_types', 'banks', 'document_types', 'holidays', 'holiday_work_positions', 'account_types', 'payment_methods', 'work_days', 'work_hours', 'line_alert_levels', 'twofa_required_roles', 'holiday_pay_rules', 'place_types', 'lead_channels'];
        $data = [];
        foreach ($fillable as $key) {
            if ($key === 'parent_id' || in_array($key, $catalogKeys, true)) {
                continue;
            }
            if ($request->has($key) && Schema::hasColumn('general_settings', $key)) {
                $data[$key] = $request->input($key);
            }
        }

        // TOR SYS-05: ตัวนับเพดานเบิก/วันเตือน — clamp ช่วงกันค่ามั่ว (NULL = ใช้ default ระบบ)
        $countBounds = [
            'withdraw_office_monthly_max' => [0, 31],
            'withdraw_new_weekly_max' => [0, 7],
            'withdraw_new_phase_max' => [0, 7],
            'expiry_warn_days' => [0, 180],
        ];
        $decimalBounds = [
            'min_profit_percent' => [0, 99],
        ];
        foreach ($countBounds as $key => [$lo, $hi]) {
            if (array_key_exists($key, $data)) {
                $raw = (string) $data[$key];
                $data[$key] = ($raw === '' || !is_numeric($raw)) ? null : max($lo, min($hi, (int) $raw));
            }
        }
        foreach ($decimalBounds as $key => [$lo, $hi]) {
            if (array_key_exists($key, $data)) {
                $raw = (string) $data[$key];
                $data[$key] = ($raw === '' || !is_numeric($raw)) ? null : max($lo, min($hi, round((float) $raw, 2)));
            }
        }

        // นับแถวที่กรอกมาแต่ถูกตัดออก เพื่อแจ้งผู้ใช้หลังบันทึก (แถวว่างทั้งแถวไม่นับ)
        $droppedRows = ['code' => [], 'text' => []];
        $noteDropped = function (string $kind, string $label, $rows, array $clean) use (&$droppedRows): void {
            $filled = array_filter(is_array($rows) ? $rows : [], function ($row): bool {
                $cells = is_array($row) ? array_filter($row, 'is_scalar') : [$row];

                return trim(implode('', $cells)) !== '';
            });
            $dropped = count($filled) - count($clean);
            if ($dropped > 0) {
                $droppedRows[$kind][] = __(':label :n รายการ', ['label' => $label, 'n' => $dropped]);
            }
        };

        // TOR SYS-17: catalog ประเภทการลา — ล้างทั้งหมด/null = คืน default ของระบบ
        if ($request->has('leave_types_rows')) {
            $rows = $request->input('leave_types_rows');
            $clean = \App\Support\LeaveTypeCatalog::normalizeRows(is_array($rows) ? $rows : []);
            $noteDropped('code', __('ประเภทการลา'), $rows, $clean);
            $data['leave_types'] = $clean !== [] ? json_encode($clean, JSON_UNESCAPED_UNICODE) : null;
        }

        // TOR SYS-17: catalog ประเภทเอกสาร (ต้องเหลือ 'other' ไว้เสมอ — ข้อมูลเก่าอ้างอิง)
        if ($request->has('document_types_rows')) {
            $rows = $request->input('document_types_rows');
            $clean = \App\Support\DocumentTypeCatalog::normalizeRows(is_array($rows) ? $rows : []);
            $noteDropped('code', __('ประเภทเอกสาร'), $rows, $clean);
            if ($clean !== [] && ! in_array('other', array_column($clean, 'value'), true)) {
                $clean[] = ['value' => 'other', 'label' => __('document registration type other')];
            }
            $data['document_types'] = $clean !== [] ? json_encode($clean, JSON_UNESCAPED_UNICODE) : null;
        }

        // TOR SYS-17: catalog รายการธนาคาร
        if ($request->has('banks_rows')) {
            $rows = $request->input('banks_rows');
            $clean = \App\Support\ThaiBankCatalog::normalizeNames(is_array($rows) ? $rows : []);
            $noteDropped('text', __('ธนาคาร'), $rows, $clean);
            $data['banks'] = $clean !== [] ? json_encode($clean, JSON_UNESCAPED_UNICODE) : null;
        }

        // TOR SYS-17: catalog ประเภทบัญชี — ล้างทั้งหมด/null = คืน default
        if ($request->has('account_types_rows')) {
            $rows = $request->input('account_types_rows');
            $clean = \App\Support\AccountTypeCatalog::normalizeRows(is_array($rows) ? $rows : []);
            $noteDropped('code', __('ประเภทบัญชี'), $rows, $clean);
            $data['account_types'] = $clean !== [] ? json_encode($clean, JSON_UNESCAPED_UNICODE) : null;
        }

        // TOR SYS-17: วิธีชำระเงินกลาง — ล้างทั้งหมด = คืนค่าเริ่มต้น 4 ชนิด
        if ($request->has('payment_methods_rows')) {
            $rows = $request->input('payment_methods_rows');
            $clean = \App\Support\PaymentMethodCatalog::normalizeRows(is_array($rows) ? $rows : []);
            $noteDropped('code', __('วิธีชำระเงิน'), $rows, $clean);
            $data['payment_methods'] = $clean !== [] ? json_encode($clean, JSON_UNESCAPED_UNICODE) : null;
        }

        // TOR SYS-17: วัน/เวลาทำงานกลาง (ใบเสนอราคา + สัญญาจ้าง) — list of strings, ล้าง = คืน default
        if ($request->has('work_days_rows')) {
            $clean = \App\Support\WorkScheduleCatalog::normalizeList((array) $request->input('work_days_rows'));
            $noteDropped('text', __('วันทำงาน'), $request->input('work_days_rows'), $clean);
            $data['work_days'] = $clean !== [] ? json_encode($clean, JSON_UNESCAPED_UNICODE) : null;
        }
        if ($request->has('work_hours_rows')) {
            $clean = \App\Support\WorkScheduleCatalog::normalizeList((array) $request->input('work_hours_rows'));
            $noteDropped('text', __('เวลาทำงาน'), $request->input('work_hours_rows'), $clean);
            $data['work_hours'] = $clean !== [] ? json_encode($clean, JSON_UNESCAPED_UNICODE) : null;
        }

        // TOR SYS-17.5: ประเภทสถานที่ (list of strings; "อื่นๆ" ระบบเติมเองเสมอ) — ล้าง = คืน default
        if ($request->has('place_types_rows')) {
            $clean = \App\Support\PlaceTypeCatalog::normalizeList((array) $request->input('place_types_rows'));
            $noteDropped('text', __('ประเภทสถานที่สำรวจ'), $request->input('place_types_rows'), $clean);
            $data['place_types'] = $clean !== [] ? json_encode($clean, JSON_UNESCAPED_UNICODE) : null;
        }

        // TOR SYS-17.5: แหล่งที่มาลูกค้า (value/label) — ล้าง = คืน default 8 ช่องทาง
        if ($request->has('lead_channels_rows')) {
            $rows = $request->input('lead_channels_rows');
            $clean = \App\Support\LeadChannelCatalog::normalizeRows(is_array($rows) ? $rows : []);
            $noteDropped('code', __('แหล่งที่มาของลูกค้า'), $rows, $clean);
            $data['lead_channels'] = $clean !== [] ? json_encode($clean, JSON_UNESCAPED_UNICODE) : null;
        }

        // TOR SYS-05: รายการวันหยุด — ล้างทั้งหมด = ไม่มีวันหยุดตั้งไว้
        $holidayIncomplete = 0;
        if ($request->has('holidays_rows')) {
            $rows = $request->input('holidays_rows');
            $rows = is_array($rows) ? $rows : [];
            $clean = \App\Support\HolidayCatalog::normalizeRows($rows);
            $sent = count(array_filter($rows, fn ($r) => is_array($r) && (($r['date'] ?? '') !== '' || ($r['name'] ?? '') !== '')));
            $holidayIncomplete = max(0, $sent - count($clean));
            $holidayReasons = $holidayIncomplete > 0 ? \App\Support\HolidayCatalog::droppedReasons($rows) : [];
            $data['holidays'] = $clean !== [] ? json_encode($clean, JSON_UNESCAPED_UNICODE) : null;
        }

        // TOR SYS-02.8: ตำแหน่งที่ต้องบังคับ 2FA — รับเฉพาะ array จาก checkbox; ว่าง = ไม่บังคับใคร
        if ($request->has('twofa_required_roles')) {
            $rows = $request->input('twofa_required_roles');
            if (is_array($rows)) {
                $clean = \App\Support\TwoFaPolicy::normalizeInput($rows);
                $data['twofa_required_roles'] = $clean !== [] ? json_encode($clean, JSON_UNESCAPED_UNICODE) : null;
            }
        }

        // TOR SYS-05b: ตำแหน่งที่ต้องทำงานวันนักขัตฤกษ์ (users.type) — owner decision 2026-12-28
        if ($request->has('holiday_work_positions')) {
            $types = \App\Support\HolidayPolicy::normalizeWorkPositions((array) $request->input('holiday_work_positions'));
            $data['holiday_work_positions'] = $types !== [] ? json_encode($types, JSON_UNESCAPED_UNICODE) : null;
        }

        // TOR SYS-05.7: ตัวคูณค่าจ้างวันหยุด — รับเฉพาะ array จากฟอร์ม, ล้าง/ว่าง = คืน default ตามกฎหมาย
        if ($request->has('holiday_pay_rules')) {
            $rulesInput = $request->input('holiday_pay_rules');
            if (is_array($rulesInput)) {
                $cleanRules = \App\Support\HolidayPayRules::normalizeInput($rulesInput);
                $data['holiday_pay_rules'] = $cleanRules !== [] ? json_encode($cleanRules, JSON_UNESCAPED_UNICODE) : null;
            }
        }

        // ข้อ 8 & 21: ค่าตั้งการแจ้งเตือนระบบคลัง (PO ฉุกเฉิน & เตือนตรวจนับรายเดือน)
        if ($request->has('warehouse_emergency_po_approval_days') && \Illuminate\Support\Facades\Schema::hasColumn('general_settings', 'warehouse_emergency_po_approval_days')) {
            $data['warehouse_emergency_po_approval_days'] = \App\Support\WarehousePolicySettings::normalizeEmergencyDays($request->input('warehouse_emergency_po_approval_days'));
        }
        if ($request->has('warehouse_count_reminder_day') && \Illuminate\Support\Facades\Schema::hasColumn('general_settings', 'warehouse_count_reminder_day')) {
            $data['warehouse_count_reminder_day'] = \App\Support\WarehousePolicySettings::normalizeCountReminderDay($request->input('warehouse_count_reminder_day'));
        }

        GeneralSetting::updateOrCreate(
            ['parent_id' => $parentId],
            $data
        );

        // catalog เปลี่ยนแล้ว — ล้าง request-cache กันหน้าเดิมอ่านค่าเก่า
        \App\Support\HolidayCatalog::flushCache();

        $shiftNotify = $request->input('shift_notify', []);
        if (is_array($shiftNotify)) {
            foreach ($shiftNotify as $dutyTimeId => $times) {
                if (!is_numeric($dutyTimeId) || !is_array($times)) {
                    continue;
                }
                $dutyTimeId = (int) $dutyTimeId;
                $exists = DutyTime::where('id', $dutyTimeId)->where('parent_id', $parentId)->exists();
                if (!$exists) {
                    continue;
                }
                GeneralSettingShiftNotification::updateOrCreate(
                    [
                        'parent_id' => $parentId,
                        'duty_time_id' => $dutyTimeId,
                    ],
                    [
                        'lineup_notify' => substr($times['lineup_notify'] ?? '06:30', 0, 5),
                        'normal_notify' => substr($times['normal_notify'] ?? '06:55', 0, 5),
                        'late_notify' => substr($times['late_notify'] ?? '07:06', 0, 5),
                        'absent_notify' => substr($times['absent_notify'] ?? '07:30', 0, 5),
                    ]
                );
            }
        }

        $redirect = redirect()->route('general-settings.index')
            ->with('success', __('General setting successfully saved.'));
        $errors = [];
        if ($holidayIncomplete > 0) {
            $parts = [];
            if (($holidayReasons['dup'] ?? 0) > 0) {
                $parts[] = __('ลงวันที่ซ้ำ :n รายการ (หนึ่งวันตั้งได้ 1 ชื่อ — ระบบใช้ชื่อแรกของวัน)', ['n' => $holidayReasons['dup']]);
            }
            if (($holidayReasons['no_date'] ?? 0) > 0) {
                $parts[] = __('วันที่ไม่ถูกต้องหรือยังว่าง :n รายการ (ต้องเลือกจากปฏิทิน)', ['n' => $holidayReasons['no_date']]);
            }
            if (($holidayReasons['no_name'] ?? 0) > 0) {
                $parts[] = __('ยังไม่มีชื่อวันหยุด :n รายการ', ['n' => $holidayReasons['no_name']]);
            }
            if (($holidayReasons['too_long'] ?? 0) > 0) {
                $parts[] = __('ชื่อยาวเกิน 80 ตัวอักษร :n รายการ', ['n' => $holidayReasons['too_long']]);
            }
            if (($holidayReasons['over'] ?? 0) > 0) {
                $parts[] = __('เกินเพดาน 200 รายการ :n รายการ', ['n' => $holidayReasons['over']]);
            }
            $detail = $parts !== [] ? implode(' · ', $parts) : __('มีวันหยุด :n รายการที่ไม่ครบ (ต้องกรอกทั้งวันที่และชื่อ)', ['n' => $holidayIncomplete]);
            $errors[] = __('มีวันหยุดที่ไม่ถูกบันทึก :n รายการ — :detail', ['n' => $holidayIncomplete, 'detail' => $detail]);
        }
        if ($droppedRows['code'] !== []) {
            $errors[] = __('มีรายการที่ไม่ถูกบันทึก: :list — ต้องกรอกทั้งรหัสและชื่อ รหัสใช้ a-z 0-9 _ - ยาว 2-30 ตัว ชื่อยาวไม่เกิน 60 ตัวอักษร และไม่เกินจำนวนสูงสุดของรายการ', ['list' => implode(', ', $droppedRows['code'])]);
        }
        if ($droppedRows['text'] !== []) {
            $errors[] = __('มีรายการที่ไม่ถูกบันทึก: :list — ชื่อซ้ำ ยาวเกินกำหนด หรือเกินจำนวนสูงสุดของรายการ', ['list' => implode(', ', $droppedRows['text'])]);
        }
        if ($errors !== []) {
            $redirect = $redirect->with('error', implode(' / ', $errors));
        }

        return $redirect;
    }
}

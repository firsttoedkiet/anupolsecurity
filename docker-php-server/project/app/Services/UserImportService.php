<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class UserImportService
{
    private const BLOCKED_ROLE_NAMES = ['client', 'security guard', 'tenant', 'maintainer'];

    public function __construct(
        private UserBankAccountInputService $bankAccountInput
    ) {
    }

    /**
     * @return array{created_count: int, failed_count: int, created_list: list<array{name: string, email: string, role: string}>, failed_list: list<array{row: int, email: string, reason: string}>}
     */
    public function import(UploadedFile $file, int $parentId): array
    {
        $path = $file->getRealPath();
        $extension = strtolower($file->getClientOriginalExtension());

        if (in_array($extension, ['xlsx', 'xls'], true)) {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $dataSheet = null;
            foreach ($spreadsheet->getAllSheets() as $s) {
                if ($s->getSheetState() === \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN) {
                    continue;
                }
                $firstRow = $s->rangeToArray('A1:' . $s->getHighestColumn() . '1', null, true, true, false)[0] ?? [];
                if (in_array('อีเมล', $firstRow, true) || in_array('email', $firstRow, true)) {
                    $dataSheet = $s;
                    break;
                }
            }
            $sheet = $dataSheet ?? $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();
        } else {
            $rows = array_map('str_getcsv', file($path) ?: []);
        }

        if (empty($rows)) {
            return [
                'created_count' => 0,
                'failed_count' => 0,
                'created_list' => [],
                'failed_list' => [['row' => 0, 'email' => '', 'reason' => __('File is empty.')]],
            ];
        }

        $header = array_map(function ($h) {
            $v = is_scalar($h) ? (string) $h : '';

            return trim(preg_replace('/^\xEF\xBB\xBF/', '', $v));
        }, $rows[0]);

        $col = fn ($th, $en) => (array_search($th, $header, true) !== false)
            ? array_search($th, $header, true)
            : array_search($en, $header, true);

        $nameCol = $col('ชื่อ', 'name');
        $emailCol = $col('อีเมล', 'email');
        $passwordCol = $col('รหัสผ่าน', 'password');
        $phoneCol = $col('หมายเลขโทรศัพท์', 'phone_number');
        $roleCol = $col('บทบาท', 'role');
        $bankAccountCol = $col('เลขที่บัญชี', 'bank_account_number');
        $bankHolderCol = $col('ชื่อเจ้าของบัญชี', 'bank_account_holder');
        $deductionCol = $col('การหักเงิน', 'deduction_mode');
        $statusCol = $col('สถานะ', 'is_active');

        if ($nameCol === false || $emailCol === false) {
            return [
                'created_count' => 0,
                'failed_count' => 0,
                'created_list' => [],
                'failed_list' => [['row' => 0, 'email' => '', 'reason' => __('CSV must have name and email columns.')]],
            ];
        }

        if ($roleCol === false) {
            return [
                'created_count' => 0,
                'failed_count' => 0,
                'created_list' => [],
                'failed_list' => [['row' => 0, 'email' => '', 'reason' => __('File must include column บทบาท or role.')]],
            ];
        }

        $authUser = User::find($parentId);
        $subscription = $authUser ? Subscription::find($authUser->subscription) : null;
        $pricingOn = getSettingsValByIdName(1, 'pricing_feature') === 'on';

        $createdList = [];
        $failedList = [];

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $rowNum = $i + 1;
            $name = isset($row[$nameCol]) ? trim((string) $row[$nameCol]) : '';
            $email = isset($row[$emailCol]) ? trim(strtolower((string) $row[$emailCol])) : '';
            $passwordRaw = ($passwordCol !== false && isset($row[$passwordCol])) ? trim((string) $row[$passwordCol]) : '';
            $phone = ($phoneCol !== false && isset($row[$phoneCol])) ? trim((string) $row[$phoneCol]) : '';
            $roleCell = ($roleCol !== false && isset($row[$roleCol])) ? trim((string) $row[$roleCol]) : '';
            $bankAccountRaw = ($bankAccountCol !== false && isset($row[$bankAccountCol])) ? trim((string) $row[$bankAccountCol]) : '';
            $bankHolderRaw = ($bankHolderCol !== false && isset($row[$bankHolderCol])) ? trim((string) $row[$bankHolderCol]) : '';
            $deductionRaw = ($deductionCol !== false && isset($row[$deductionCol])) ? trim((string) $row[$deductionCol]) : '';
            $statusRaw = ($statusCol !== false && isset($row[$statusCol])) ? trim((string) $row[$statusCol]) : '';

            if ($name === '' && $email === '') {
                continue;
            }

            if ($name === '') {
                $failedList[] = ['row' => $rowNum, 'email' => $email, 'reason' => __('Name is required.')];
                continue;
            }

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $failedList[] = ['row' => $rowNum, 'email' => $email, 'reason' => __('Invalid email.')];
                continue;
            }

            if ($roleCell === '') {
                $failedList[] = ['row' => $rowNum, 'email' => $email, 'reason' => __('Role is required in the role column.')];
                continue;
            }

            $role = $this->resolveRoleForRow($roleCell, $parentId);
            if ($role === null) {
                $failedList[] = ['row' => $rowNum, 'email' => $email, 'reason' => __('Invalid or unknown role.')];
                continue;
            }

            if (User::where('email', $email)->exists()) {
                $failedList[] = ['row' => $rowNum, 'email' => $email, 'reason' => __('Email already exists.')];
                continue;
            }

            if ($pricingOn && $authUser && $subscription && $subscription->user_limit != 0) {
                $totalUser = $authUser->totalUser();
                if ($totalUser >= $subscription->user_limit) {
                    $failedList[] = ['row' => $rowNum, 'email' => $email, 'reason' => __('Your user limit is over, please upgrade your subscription.')];
                    continue;
                }
            }

            $password = $passwordRaw !== '' ? $passwordRaw : Str::random(12);
            if (strlen($password) < 6) {
                $failedList[] = ['row' => $rowNum, 'email' => $email, 'reason' => __('Password must be at least 6 characters.')];
                continue;
            }

            $bank = $this->bankAccountInput->normalize(
                $bankAccountRaw !== '' ? $bankAccountRaw : null,
                $bankHolderRaw !== '' ? $bankHolderRaw : null
            );

            $user = new User();
            $user->name = $name;
            $user->email = $email;
            $user->phone_number = $phone !== '' ? $phone : null;
            $user->bank_account_number = $bank['bank_account_number'];
            $user->bank_account_holder = $bank['bank_account_holder'];
            $user->password = Hash::make($password);
            $user->type = $role->name;
            $user->email_verified_at = now();
            $user->profile = 'avatar.jpg';
            $user->lang = 'english';
            $user->parent_id = $parentId;
            [$user->deduct_social_security, $user->deduct_withholding_tax] = $this->deductionFlagsFromImportCell($deductionRaw);
            $user->is_active = $this->isActiveFromImportCell($statusRaw) ? 1 : 0;
            $user->save();
            $user->assignRole($role);

            $this->sendUserCreatedNotification($user, $password, $parentId);

            $createdList[] = ['name' => $name, 'email' => $email, 'role' => $role->name];
        }

        return [
            'created_count' => count($createdList),
            'failed_count' => count($failedList),
            'created_list' => $createdList,
            'failed_list' => $failedList,
        ];
    }

    /**
     * @return array{0: bool, 1: bool}
     */
    private function deductionFlagsFromImportCell(string $v): array
    {
        $v = trim($v);
        if ($v === '') {
            return [false, false];
        }
        $lower = strtolower($v);
        if ($v === 'หักทั้งคู่' || $lower === 'both') {
            return [true, true];
        }
        if ($v === 'ไม่หัก' || $lower === 'none') {
            return [false, false];
        }
        if ($v === 'หักประกันสังคม' || $lower === 'social') {
            return [true, false];
        }
        if ($v === 'หักภาษีหัก ณ ที่จ่าย' || $lower === 'tax' || $lower === 'withholding') {
            return [false, true];
        }

        return [false, false];
    }

    private function isActiveFromImportCell(string $v): bool
    {
        $v = trim($v);
        if ($v === '') {
            return true;
        }
        $lower = mb_strtolower($v, 'UTF-8');
        if (in_array($lower, ['ระงับ', 'inactive', 'no', '0', 'n', 'ปิด', 'disabled'], true)) {
            return false;
        }
        if (in_array($lower, ['ใช้งาน', 'active', 'yes', '1', 'y', 'เปิด', 'enabled'], true)) {
            return true;
        }

        return true;
    }

    private function resolveRoleForRow(string $roleCell, int $parentId): ?Role
    {
        $base = fn () => Role::where('parent_id', $parentId)->whereNotIn('name', self::BLOCKED_ROLE_NAMES);

        if (preg_match('/^\d+$/', $roleCell)) {
            return $base()->where('id', (int) $roleCell)->first();
        }

        $normalized = mb_strtolower($roleCell, 'UTF-8');

        return $base()->whereRaw('LOWER(name) = ?', [$normalized])->first();
    }

    private function sendUserCreatedNotification(User $user, string $plainPassword, int $parentId): void
    {
        $notification = Notification::where('parent_id', $parentId)->where('module', 'user_create')->first();
        if (empty($notification)) {
            return;
        }

        $setting = settings();
        $notificationResponse = MessageReplace($notification, $user->id);
        $data = [
            'subject' => $notificationResponse['subject'],
            'message' => $notificationResponse['message'],
            'module' => 'user_create',
            'password' => $plainPassword,
            'logo' => $setting['company_logo'] ?? '',
        ];
        $to = $user->email;

        if ((int) $notification->enabled_email === 1) {
            commonEmailSend($to, $data);
        }
        if ((int) $notification->enabled_sms === 1 && !empty($user->phone_number)) {
            $twilioSid = getSettingsValByName('twilio_sid');
            if (!empty($twilioSid)) {
                send_twilio_msg($user->phone_number, $notificationResponse['sms_message'] ?? '');
            }
        }
    }
}

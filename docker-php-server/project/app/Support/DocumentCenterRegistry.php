<?php

namespace App\Support;

use App\Models\Leave;
use App\Models\SecurityEmploymentContract;
use App\Models\WithdrawMoney;

/**
 * TOR SYS-12: ทะเบียนไฟล์แนบกลาง (document center) — รวมรายการไฟล์ของโมดูลสำคัญ
 * ทุกรายการผูกกับดิสก์ public และ filter ตาม parent_id ของ tenant ปัจจุบัน
 *
 * 'files' => col => [
 *     'dir'   => โฟลเดอร์ในดิสก์ public (ถ้าคอลัมน์เก็บแค่ basename) หรือ null (ถ้าเก็บ relative path เต็ม),
 *     'title' => ป้ายชื่อไฟล์,
 * ]
 */
class DocumentCenterRegistry
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function entries(): array
    {
        return [
            'leave' => [
                'model' => Leave::class,
                'perm' => 'manage leave',
                'label' => __('Leaves'),
                'search' => ['document_number', 'employee_code'],
                'files' => [
                    'attachment' => ['dir' => 'upload/leave', 'title' => __('Leave attachment')],
                ],
            ],
            'withdraw_money' => [
                'model' => WithdrawMoney::class,
                'perm' => 'manage withdraw money',
                'label' => __('Withdraw Money'),
                'search' => [],
                'files' => [
                    'signed_attachment' => ['dir' => 'upload/withdraw-money-report', 'title' => __('Signed report')],
                ],
            ],
            'security_employment_contract' => [
                'model' => SecurityEmploymentContract::class,
                'perm' => 'manage security employment contract',
                'label' => __('Security Employment Contract'),
                'search' => ['contract_no'],
                'files' => [
                    'client_draft_pdf_path' => ['dir' => null, 'title' => __('Draft contract PDF')],
                    'signed_attachment' => ['dir' => null, 'title' => __('Signed contract PDF')],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function entry(string $key): ?array
    {
        return self::entries()[$key] ?? null;
    }

    /**
     * ระบุ path จริงของไฟล์ในดิสก์ public จากค่าในคอลัมน์
     *
     * @param  array<string, mixed>  $fileMeta
     */
    public static function resolveDiskPath(?string $columnValue, ?string $dir): ?string
    {
        $value = trim((string) $columnValue);
        if ($value === '' || str_contains($value, '..') || str_contains($value, "\0")) {
            return null;
        }

        $path = $dir !== null ? $dir.'/'.basename($value) : ltrim($value, '/');

        return $path !== '' ? $path : null;
    }

    /**
     * ป้ายชื่อรายการ (record label) สำหรับแสดงในตาราง
     *
     * @param  \Illuminate\Database\Eloquent\Model  $record
     */
    public static function recordLabel(string $key, $record): string
    {
        switch ($key) {
            case 'leave':
                return (string) ($record->document_number ?: $record->employee_code ?: ('#'.$record->id));
            case 'withdraw_money':
                return 'WD-'.($record->id ?? '').($record->withdraw_date ? ' · '.$record->withdraw_date : '');
            case 'security_employment_contract':
                return (string) ($record->contract_no ?: ('#'.$record->id));
            default:
                return '#'.($record->id ?? '');
        }
    }
}

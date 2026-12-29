<?php

namespace App\Support;

use App\Models\GeneralSetting;
use Illuminate\Support\Facades\Auth;

/**
 * TOR SYS-17: "วิธีชำระเงิน" เป็นรายการกลางที่ tenant แก้จากหน้าจอได้
 * เก็บใน general_settings.payment_methods (JSON) — ว่าง/พัง = กลับค่า default
 * รูปแบบ: [{"value":"bank","label":"โอนผ่านธนาคาร"}, ...]
 * ฟอร์มที่ใช้: บันทึกการชำระเงินของใบแจ้งหนี้ (invoice_payments.payment_type เก็บ value)
 * ค่ายืนยันจากช่องทางออนไลน์ (Stripe/Paypal ฯลฯ) เป็นค่าเทคนิคที่โค้ดเขียนเอง — ไม่อยู่ใน catalog แต่แสดง/รับค่าได้เสมอ
 */
class PaymentMethodCatalog
{
    public const DEFAULTS = [
        'bank' => 'โอนผ่านธนาคาร',
        'cash' => 'เงินสด',
        'upi' => 'UPI',
        'cheque' => 'เช็ค',
    ];

    /** ค่าที่ระบบ gateway เขียนเอง — รับได้และแสดงได้เสมอ ห้ามลบทิ้ง */
    public const GATEWAYS = [
        'Bank Transfer' => 'โอนผ่านบัญชี (ออนไลน์)',
        'Stripe' => 'Stripe',
        'Paypal' => 'Paypal',
        'Flutterwave' => 'Flutterwave',
        'Paystack' => 'Paystack',
    ];

    /**
     * @return array<string, string> value => label (เฉพาะที่เลือกในฟอร์มได้)
     */
    public static function options(?int $parentId = null): array
    {
        $parentId = $parentId ?? self::currentParentId();

        try {
            $raw = GeneralSetting::getForParent($parentId)['payment_methods'] ?? null;
        } catch (\Throwable $e) {
            return self::DEFAULTS;
        }

        if (! is_string($raw) || trim($raw) === '') {
            return self::DEFAULTS;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || $decoded === []) {
            return self::DEFAULTS;
        }

        $out = [];
        foreach ($decoded as $row) {
            if (! is_array($row)) {
                continue;
            }
            $value = (string) ($row['value'] ?? '');
            $label = trim((string) ($row['label'] ?? ''));
            if (preg_match('/^[a-z0-9_-]{2,30}$/', $value) === 1 && $label !== '') {
                $out[$value] = mb_substr($label, 0, 60);
            }
        }

        return $out !== [] ? $out : self::DEFAULTS;
    }

    /**
     * ค่าที่ยอมรับในฟอร์มชำระเงิน = catalog ของ tenant + ค่า gateway ของระบบ
     * @return list<string>
     */
    public static function acceptedValues(?int $parentId = null): array
    {
        return array_merge(array_keys(self::options($parentId)), array_keys(self::GATEWAYS));
    }

    /** แสดงชื่อจากค่าที่เก็บไว้ — ค่าที่ไม่รู้จัก (โดนลบ/catalog อื่น) แสดงค่าเดิมไม่พัง */
    public static function displayLabel(?string $value, ?int $parentId = null): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return self::options($parentId)[$value] ?? self::GATEWAYS[$value] ?? $value;
    }

    public static function isValid(?string $value, ?int $parentId = null): bool
    {
        return $value !== null && $value !== '' && in_array($value, self::acceptedValues($parentId), true);
    }

    public static function normalizeRows(array $rows): array
    {
        $clean = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $value = strtolower(trim((string) ($row['value'] ?? '')));
            $label = trim((string) ($row['label'] ?? ''));
            if ($value === '' && $label === '') {
                continue;
            }
            if (preg_match('/^[a-z0-9_-]{2,30}$/', $value) !== 1) {
                continue;
            }
            if ($label === '' || mb_strlen($label) > 60) {
                continue;
            }
            if (count($clean) >= 20) {
                break;
            }
            $clean[] = ['value' => $value, 'label' => $label];
        }

        return $clean;
    }

    private static function currentParentId(): int
    {
        foreach (['web', 'sanctum', 'api'] as $guard) {
            try {
                $u = Auth::guard($guard)->user();
            } catch (\Throwable $e) {
                continue;
            }
            if ($u && isset($u->parent_id)) {
                return (int) $u->parent_id;
            }
        }

        return 0;
    }
}

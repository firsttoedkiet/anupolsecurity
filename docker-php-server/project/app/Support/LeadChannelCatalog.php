<?php

namespace App\Support;

use App\Models\GeneralSetting;
use Illuminate\Support\Facades\Auth;

/**
 * TOR SYS-17.5: "แหล่งที่มาลูกค้า" (lead channel) เป็นรายการกลางที่ tenant แก้จากหน้าจอได้
 * เก็บใน general_settings.lead_channels (JSON rows) รูปแบบ [{"value":"website","label":"เว็บไซต์"}, ...]
 * DB ของ lead เก็บ value ภาษาอังกฤษ (website/phone/line/...) — ว่าง/พัง = กลับค่า default
 * label() ยังถอยกลับไปใช้ชื่อเดิม (CHANNEL_LABELS_TH เดิม) เพื่อให้ข้อมูลเก่าที่ช่องทางถูกนำออกแล้วแสดงได้
 */
class LeadChannelCatalog
{
    /**
     * ค่า legacy = ชื่อไทยที่ระบบเคยใช้ (ย้ายมาจาก MarketingPipelineController::CHANNEL_LABELS_TH)
     */
    public const DEFAULTS = [
        'website' => 'เว็บไซต์',
        'phone' => 'โทรศัพท์',
        'line' => 'ไลน์ (LINE)',
        'facebook' => 'เฟซบุ๊ก (Facebook)',
        'referral' => 'แนะนำ / บอกต่อ',
        'walk_in' => 'ติดต่อหน้างาน',
        'email' => 'อีเมล',
        'other' => 'อื่นๆ',
    ];

    /**
     * @return array<string, string> value => label
     */
    public static function options(?int $parentId = null): array
    {
        $parentId = $parentId ?? self::currentParentId();

        try {
            $raw = GeneralSetting::getForParent($parentId)['lead_channels'] ?? null;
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
     * @return list<string>
     */
    public static function values(?int $parentId = null): array
    {
        return array_keys(self::options($parentId));
    }

    /**
     * ชื่อที่แสดง: catalog ปัจจุบัน → ชื่อเดิม (legacy) → ค่าดิบ
     */
    public static function label(?string $channel, ?int $parentId = null): string
    {
        if ($channel === null || $channel === '') {
            return '-';
        }

        return self::options($parentId)[$channel] ?? self::DEFAULTS[$channel] ?? $channel;
    }

    public static function isValid(?string $channel, ?int $parentId = null): bool
    {
        return $channel !== null && $channel !== '' && array_key_exists($channel, self::options($parentId));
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

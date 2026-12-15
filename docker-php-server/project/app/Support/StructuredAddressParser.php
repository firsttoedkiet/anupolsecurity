<?php

namespace App\Support;

/**
 * แยกที่อยู่จากสตริงที่สร้างจากแอปมือถือ (composeStructuredAddress)
 * หรือจากโมดัลเว็บ job_application (house + ต./อ./จ.)
 */
final class StructuredAddressParser
{
    /**
     * @return array{house: string, moo: string, road: string, subdistrict: string, district: string, province: string}
     */
    public static function parseForDocument(?string $address): array
    {
        $empty = static fn (): array => [
            'house' => '-',
            'moo' => '-',
            'road' => '-',
            'subdistrict' => '-',
            'district' => '-',
            'province' => '-',
        ];

        if ($address === null || trim($address) === '') {
            return $empty();
        }

        $normalized = trim(preg_replace('/\s+/u', ' ', $address));

        $mobile = self::parseMobileAppFormat($normalized);
        if ($mobile !== null) {
            return $mobile;
        }

        $web = self::parseWebModalFormat($normalized);
        if ($web !== null) {
            return $web;
        }

        $out = $empty();
        $out['house'] = $normalized;

        return $out;
    }

    /**
     * เช่น: เลขที่ 20 หมู่ที่ 3 - แขวง/ต.นาพละ เขต/อ.เมือง จ.ตรัง
     * หรือไม่มีถนน/ซอย: เลขที่ 20 หมู่ที่ 3 แขวง/ต.นาพละ ...
     */
    private static function parseMobileAppFormat(string $s): ?array
    {
        if (! str_starts_with($s, 'เลขที่')) {
            return null;
        }

        $withRoad = '/^เลขที่\s+(.+?)\s+หมู่ที่\s+(.+?)\s+(.+?)\s+แขวง\/ต\.(.+?)\s+เขต\/อ\.(.+?)\s+จ\.(.+)$/u';
        if (preg_match($withRoad, $s, $m)) {
            return [
                'house' => trim($m[1]),
                'moo' => trim($m[2]),
                'road' => trim($m[3]) !== '' ? trim($m[3]) : '-',
                'subdistrict' => trim($m[4]),
                'district' => trim($m[5]),
                'province' => trim($m[6]),
            ];
        }

        $noRoad = '/^เลขที่\s+(.+?)\s+หมู่ที่\s+(.+?)\s+แขวง\/ต\.(.+?)\s+เขต\/อ\.(.+?)\s+จ\.(.+)$/u';
        if (preg_match($noRoad, $s, $m)) {
            return [
                'house' => trim($m[1]),
                'moo' => trim($m[2]),
                'road' => '-',
                'subdistrict' => trim($m[3]),
                'district' => trim($m[4]),
                'province' => trim($m[5]),
            ];
        }

        return null;
    }

    /**
     * เช่น: 20 ต.นาพละ อ.เมือง จ.ตรัง 92000
     */
    private static function parseWebModalFormat(string $s): ?array
    {
        $pattern = '/^(.+?)\s+ต\.(.+?)\s+อ\.(.+?)\s+จ\.(.+?)(?:\s+(\d{5}))?$/u';
        if (! preg_match($pattern, $s, $m)) {
            return null;
        }

        return [
            'house' => trim($m[1]),
            'moo' => '-',
            'road' => '-',
            'subdistrict' => trim($m[2]),
            'district' => trim($m[3]),
            'province' => trim($m[4]),
        ];
    }
}

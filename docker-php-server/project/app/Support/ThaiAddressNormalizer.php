<?php

namespace App\Support;

class ThaiAddressNormalizer
{
    /**
     * @param  mixed  $raw
     * @return array<int, array{name_th: string, districts: array<int, array{name_th: string, sub_districts: array<int, array{name_th: string, zip_code: string}>}>}>
     */
    public static function normalize(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $provinces = [];
        foreach ($raw as $p) {
            if (! is_array($p)) {
                continue;
            }
            $provinceName = self::thName($p);
            if ($provinceName === '') {
                continue;
            }

            $districtsOut = [];
            $districtsRaw = $p['districts'] ?? [];
            if (is_array($districtsRaw)) {
                foreach ($districtsRaw as $d) {
                    if (! is_array($d)) {
                        continue;
                    }
                    $districtName = self::thName($d);
                    if ($districtName === '') {
                        continue;
                    }

                    $subsOut = [];
                    $subRaw = $d['sub_districts'] ?? $d['subdistricts'] ?? [];
                    if (is_array($subRaw)) {
                        foreach ($subRaw as $s) {
                            if (! is_array($s)) {
                                continue;
                            }
                            $subName = self::thName($s);
                            if ($subName === '') {
                                continue;
                            }
                            $zip = $s['zip_code'] ?? $s['zipcode'] ?? '';
                            $subsOut[] = [
                                'name_th' => $subName,
                                'zip_code' => $zip !== null && $zip !== '' ? (string) $zip : '',
                            ];
                        }
                    }

                    $districtsOut[] = [
                        'name_th' => $districtName,
                        'sub_districts' => $subsOut,
                    ];
                }
            }

            $provinces[] = [
                'name_th' => $provinceName,
                'districts' => $districtsOut,
            ];
        }

        return $provinces;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function thName(array $row): string
    {
        if (! empty($row['name_th']) && is_string($row['name_th'])) {
            return trim($row['name_th']);
        }

        $name = $row['name'] ?? null;
        if (is_array($name) && ! empty($name['th']) && is_string($name['th'])) {
            return trim($name['th']);
        }

        foreach (['province', 'district', 'sub_district', 'subdistrict'] as $key) {
            if (! empty($row[$key]) && is_string($row[$key])) {
                return trim($row[$key]);
            }
        }

        return '';
    }
}

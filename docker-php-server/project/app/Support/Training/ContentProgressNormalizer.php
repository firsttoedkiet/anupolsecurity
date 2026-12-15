<?php

namespace App\Support\Training;

use App\Models\Training\TrainingCourse;

/**
 * แปลง content_progress จาก JSON array (legacy / ผิดรูปแบบ) เป็น associative ตาม id เนื้อหา
 * แอปมือถือใช้ progress[String(contentId)] — ต้องไม่เป็น list แบบ ["2026-..."]
 */
final class ContentProgressNormalizer
{
    /**
     * @param  array<int|string, mixed>|null  $raw
     * @return array<string, string>
     */
    public static function toKeyedByContentId(?TrainingCourse $course, ?array $raw): array
    {
        if ($raw === null || $raw === []) {
            return [];
        }

        if (!array_is_list($raw)) {
            return self::stringKeysOnly($raw);
        }

        if ($course === null) {
            return [];
        }

        $contentIds = $course->contents()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id')
            ->values()
            ->all();

        $out = [];
        foreach ($raw as $i => $v) {
            if ($v === null || $v === '') {
                continue;
            }
            if (!isset($contentIds[$i])) {
                continue;
            }
            $out[(string) $contentIds[$i]] = is_string($v) ? $v : (string) $v;
        }

        return $out;
    }

    /**
     * @param  array<int|string, mixed>  $raw
     * @return array<string, string>
     */
    public static function stringKeysOnly(array $raw): array
    {
        $out = [];
        foreach ($raw as $k => $v) {
            if ($v === null || $v === '') {
                continue;
            }
            $out[(string) $k] = is_string($v) ? $v : (string) $v;
        }

        return $out;
    }
}

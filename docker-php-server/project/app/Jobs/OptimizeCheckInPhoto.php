<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * ย่อรูป check-in ที่เพิ่ง storeAs (TOR SYS-19) — GD ล้วน กัน storage บวม
 * ล้มเหลวแล้วไม่ทำลายของเดิม: เขียนไฟล์ .tmp แล้ว rename เฉพาะเมื่อสำเร็จ
 * หมายเหตุ: QUEUE_CONNECTION=sync จะรัน inline ทันที (still works)
 */
class OptimizeCheckInPhoto implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(
        public string $disk,
        public string $relativePath,
    ) {
    }

    public function handle(): void
    {
        try {
            $this->compress();
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function compress(): void
    {
        if (! function_exists('imagecreatefromstring')) {
            return; // PHP ไม่มี GD — ปล่อยไฟล์เดิม
        }

        $disk = Storage::disk($this->disk);
        $abs = $disk->path($this->relativePath);
        if (! is_file($abs)) {
            return;
        }

        $info = @getimagesize($abs);
        if (! $info) {
            return;
        }

        [$width, $height, $type] = $info;
        $allowed = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
        if (! in_array($type, $allowed, true) || $width < 1 || $height < 1) {
            return;
        }

        $maxWidth = (int) config('photo.max_width', 1600);
        $size = (int) @filesize($abs);
        if ($width <= $maxWidth && $size <= (int) config('photo.skip_under_bytes', 307200)) {
            return; // เล็กพออยู่แล้ว
        }

        $binary = @file_get_contents($abs);
        $image = $binary === false ? false : @imagecreatefromstring($binary);
        if (! $image) {
            return;
        }

        if ($width > $maxWidth) {
            $targetHeight = max(1, (int) round($height * ($maxWidth / $width)));
            $scaled = imagescale($image, $maxWidth, $targetHeight);
            if ($scaled) {
                imagedestroy($image);
                $image = $scaled;
            }
        }

        $quality = (int) config('photo.jpeg_quality', 82);
        $tmp = $abs.'.tmp';

        $written = match ($type) {
            IMAGETYPE_JPEG => imagejpeg($image, $tmp, $quality),
            IMAGETYPE_WEBP => function_exists('imagewebp') && imagewebp($image, $tmp, $quality),
            default => (function () use ($image, $tmp): bool {
                imagealphablending($image, false);
                imagesavealpha($image, true);

                return imagepng($image, $tmp, 6);
            })(),
        };

        imagedestroy($image);

        if ($written && is_file($tmp) && @filesize($tmp) < $size) {
            @rename($tmp, $abs);
            @chmod($abs, 0644);
        } else {
            @unlink($tmp);
        }
    }
}

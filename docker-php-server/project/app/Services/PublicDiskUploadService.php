<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class PublicDiskUploadService
{
    /**
     * เก็บไฟล์บนดิสก์ public โดยใช้ชื่อไฟล์ที่คาดเดาไม่ได้และไม่มีอักขระพิเศษ/ภาษาไทยใน path
     * (ลดปัญหา fopen / realpath บน Windows และความปลอดภัยของชื่อไฟล์)
     */
    public function store(UploadedFile $file, string $relativeDirectory): string
    {
        if (!$file->isValid()) {
            throw new \InvalidArgumentException('Invalid upload.');
        }

        // TOR SYS-12: สแกนมัลแวร์ก่อนเขียนลงดิสก์ — ติดเชื้อ = InfectedFileException (render เป็น 422/redirect เอง)
        app(FileScanService::class)->assertClean($file);

        $relativeDirectory = trim($relativeDirectory, '/');
        $filename = Str::uuid()->toString() . '_' . time() . '.' . $this->safeExtension($file);
        $file->storeAs($relativeDirectory, $filename, 'public');

        return $filename;
    }

    private function safeExtension(UploadedFile $file): string
    {
        // ใช้นามสกุลจาก client ก่อน: xlsx/docx/pptx เป็น ZIP ภายใน ทำให้ guessExtension() ได้ "zip"
        // ถ้าเอา guess ก่อน ไฟล์จะกลายเป็น .zip ทำให้เปิดด้วย Excel/Word ไม่ตรงหรือเข้าใจว่าอัปโหลดไม่สำเร็จ
        $fromClient = strtolower((string) $file->getClientOriginalExtension());
        $fromClient = preg_replace('/[^a-z0-9]/', '', $fromClient);

        $fromGuess = strtolower((string) ($file->guessExtension() ?: ''));
        $fromGuess = preg_replace('/[^a-z0-9]/', '', $fromGuess);

        $ext = $fromClient !== '' ? $fromClient : ($fromGuess !== '' ? $fromGuess : 'bin');

        return substr($ext, 0, 10);
    }
}

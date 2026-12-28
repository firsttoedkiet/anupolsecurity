<?php

namespace App\Services;

use App\Exceptions\InfectedFileException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * TOR SYS-12: สแกนมัลแวร์ไฟล์อัปโหลดผ่าน clamd (ClamAV daemon) แบบ INSTREAM บน TCP
 * — ไม่ใช้ shell exec, ไม่พึ่ง package นอก
 * ถ้า CLAMAV_ENABLED=false → ข้ามเงียบ (skipped); daemon ใช้ไม่ได้ → fail-open + log
 * (หรือ fail-closed ได้ผ่าน config uploads.scan.fail_closed)
 */
class FileScanService
{
    /**
     * @return string 'clean' | 'skipped'
     * @throws InfectedFileException เมื่อตรวจเจอเชื้อ
     */
    public function assertClean(UploadedFile $file): string
    {
        $result = $this->scanPath($file->getRealPath() ?: '');

        if ($result === 'infected') {
            throw new InfectedFileException('Malware scan failed for uploaded file.');
        }

        return $result === 'clean' ? 'clean' : 'skipped';
    }

    /**
     * @return string 'clean' | 'infected' | 'skipped'
     */
    public function scanPath(string $absPath): string
    {
        $cfg = config('uploads.scan', []);
        if (empty($cfg['enabled']) || $absPath === '' || ! is_readable($absPath)) {
            return 'skipped';
        }

        $host = (string) ($cfg['host'] ?? 'clamav');
        $port = (int) ($cfg['port'] ?? 3310);
        $timeout = max(1, (int) ($cfg['timeout_seconds'] ?? 10));

        $sock = @fsockopen($host, $port, $errno, $errstr, $timeout);
        if ($sock === false) {
            Log::warning('ClamAV unreachable during upload scan', [
                'host' => $host, 'port' => $port, 'error' => $errstr, 'fail_closed' => ! empty($cfg['fail_closed']),
            ]);
            if (! empty($cfg['fail_closed'])) {
                return 'infected'; // ปฏิเสธไฟล์เมื่อ scan บังคับจริง
            }

            return 'skipped';
        }

        try {
            stream_set_timeout($sock, $timeout);

            // ping ก่อน — ปกติ + NO ACCESS ถือว่า daemon พร้อม (บาง image จำกัดคำสั่ง)
            $response = $this->command($sock, 'zPING');
            if (! str_starts_with($response, 'PONG')) {
                Log::info('ClamAV ping unexpected response, skipping scan', ['response' => trim($response)]);

                return empty($cfg['fail_closed']) ? 'skipped' : 'infected';
            }

            $result = $this->instream($sock, $absPath);
            if (str_contains($result, ' FOUND')) {
                Log::warning('Infected upload rejected', ['path' => basename($absPath), 'result' => trim($result)]);

                return 'infected';
            }

            return 'clean';
        } catch (\Throwable $e) {
            Log::warning('ClamAV scan error', ['error' => $e->getMessage(), 'path' => basename($absPath)]);

            return empty($cfg['fail_closed']) ? 'skipped' : 'infected';
        } finally {
            fclose($sock);
        }
    }

    private function command($sock, string $cmd): string
    {
        fwrite($sock, $cmd . "\n");

        return (string) fgets($sock, 4096);
    }

    /**
     * INSTREAM protocol: zINSTREAM → [4-byte BE length][chunk]... → 00000000 → อ่านคำตอบ
     */
    private function instream($sock, string $absPath): string
    {
        fwrite($sock, "zINSTREAM\n");

        $fh = fopen($absPath, 'rb');
        if ($fh === false) {
            throw new \RuntimeException('Cannot open file for scan');
        }

        try {
            while (! feof($fh)) {
                $chunk = fread($fh, 8192);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                fwrite($sock, pack('N', strlen($chunk)) . $chunk);
            }
        } finally {
            fclose($fh);
        }

        fwrite($sock, pack('N', 0));

        $out = '';
        while (! feof($sock)) {
            $line = fgets($sock, 4096);
            if ($line === false) {
                break;
            }
            $out .= $line;
            if (str_ends_with($out, "\x00") || str_contains($out, 'OK') || str_contains($out, 'FOUND')) {
                break;
            }
        }

        return $out;
    }
}

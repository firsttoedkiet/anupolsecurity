<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

/**
 * TOR SYS-19: health endpoint สำหรับ container healthcheck / external monitoring
 * ปลอดภัยพอจะเปิด public — ตอบแค่ ok/degraded + ผลตรวจ db/storage ไม่เปิดเผยข้อมูลระบบ
 * ใช้กับ /up (web) — คำตอบเดิมสำหรับ nginx→fpm→app→db ทั้งเส้น
 */
class HealthController extends Controller
{
    public function __invoke(): \Illuminate\Http\JsonResponse
    {
        $checks = [
            'db' => $this->checkDb(),
            'storage' => is_writable(storage_path()) && is_writable(storage_path('logs')),
        ];

        $ok = ! in_array(false, $checks, true);

        return response()->json([
            'status' => $ok ? 'ok' : 'degraded',
            'checks' => $checks,
            'time' => now()->toIso8601String(),
        ], $ok ? 200 : 503);
    }

    private function checkDb(): bool
    {
        try {
            DB::connection()->getPdo();
            DB::connection()->select('select 1');

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}

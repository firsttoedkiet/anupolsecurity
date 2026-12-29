<?php

namespace App\Models\Concerns;

use App\Services\ApprovalService;
use Illuminate\Support\Facades\Log;

/**
 * บันทึกการตัดสินใจอนุมัติ/ปฏิเสธลง approval_decisions อัตโนมัติ
 * เมื่อคอลัมน์สถานะของโมดูลใน ApprovalService::modules() เปลี่ยนค่า
 * — ครอบคลุมทุกเส้นทาง (web, mobile API, scheduler) โดยไม่ต้องแก้ controller แต่ละตัว
 *
 * เมื่อคำสั่งมาจากกล่องรับอนุมัติกลาง ApprovalService::decide() จะตั้ง inbox hint
 * ไว้ก่อน source/on_behalf_of/reason จะถูกบันทึกตามแหล่งที่มาจริง
 */
trait RecordsApprovalDecisions
{
    public static function bootRecordsApprovalDecisions(): void
    {
        static::updated(function ($model): void {
            $config = ApprovalService::configForModel($model);
            if ($config === null) {
                return;
            }

            $column = $config['status_column'];
            if (! $model->wasChanged($column)) {
                return;
            }

            $new = (string) ($model->getAttribute($column) ?? '');
            // เปลี่ยนระหว่างสถานะที่อนุมัติแล้วด้วยกัน เช่น คลังส่งใบสั่งซื้อให้ผู้ขาย ไม่ใช่การอนุมัติครั้งใหม่
            if (in_array($new, $config['approved_values'], true)
                && in_array((string) $model->getOriginal($column), $config['approved_values'], true)) {
                return;
            }
            if (in_array($new, $config['approved_values'], true)) {
                $action = 'approved';
            } elseif (in_array($new, $config['rejected_values'], true)) {
                $action = 'rejected';
            } else {
                return;
            }

            try {
                ApprovalService::recordDecision($model, $action, $config);
            } catch (\Throwable $e) {
                Log::warning('Approval decision log failed: '.$e->getMessage());
            }
        });
    }
}

<?php

namespace App\Jobs;

use App\Models\ExportJob;
use App\Models\User;
use App\Services\Export\ExportRegistry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

/**
 * สร้างไฟล์ Excel เบื้องหลัง (TOR SYS-06)
 * หมายเหตุ: ค่าเริ่มต้น QUEUE_CONNECTION=sync → รัน inline (ปลอดภัย แต่ยังไม่ async);
 * เปิดใช้ async จริงต้องตั้ง queue เป็น redis/database แล้วรัน queue:worker
 */
class RunExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public int $exportJobId)
    {
    }

    public function handle(): void
    {
        $record = ExportJob::find($this->exportJobId);
        if (! $record || in_array($record->status, [ExportJob::STATUS_DONE, ExportJob::STATUS_FAILED], true)) {
            return;
        }

        $module = ExportRegistry::get($record->module);
        $user = User::find($record->user_id);
        if (! $module || ! $user) {
            $record->update([
                'status' => ExportJob::STATUS_FAILED,
                'error' => 'ไม่พบ module หรือผู้ใช้ของงานนี้',
                'finished_at' => now(),
            ]);

            return;
        }

        $record->update(['status' => ExportJob::STATUS_PROCESSING]);

        // ให้ service ที่อ้าง auth()/parentId() ทำงานเหมือนตอนอยู่ใน request
        Auth::login($user);

        try {
            [$exportable, $fileName] = $module['build']((int) $record->parent_id, (array) $record->filters, $user);

            $relative = 'export_'.$record->id.'_'.preg_replace('/[^A-Za-z0-9_.-]/', '_', $fileName);
            Storage::disk('exports')->put($relative, ''); // ให้ folder ถูกสร้างก่อน
            Excel::store($exportable, $relative, 'exports');

            $record->update([
                'status' => ExportJob::STATUS_DONE,
                'file_path' => $relative,
                'file_name' => $fileName,
                'finished_at' => now(),
                'expires_at' => now()->addDays(7),
            ]);
        } catch (Throwable $e) {
            report($e);
            $record->update([
                'status' => ExportJob::STATUS_FAILED,
                'error' => mb_substr($e->getMessage(), 0, 1000),
                'finished_at' => now(),
            ]);
        } finally {
            Auth::logout();
        }
    }
}

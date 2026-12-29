<?php

namespace App\Support;

use App\Models\DocumentAccessLog;
use App\Models\DocumentFileVersion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * TOR SYS-12: เก็บเวอร์ชันไฟล์แนบเมื่อมีการแทนที่ + บันทึกประวัติการเข้าถึงรายไฟล์
 *
 * ผูกกับทะเบียนกลาง DocumentCenterRegistry — ทุกไฟล์ที่ศูนย์เอกสารรวมไว้
 * จะถูกสำเนาเวอร์ชันเก่านำไปเก็บในโฟลเดอร์ document-versions ของดิสก์ public
 * ซึ่งรวมอยู่ในชุดสำรองข้อมูลเดียวกับไฟล์ปัจจุบันอยู่แล้ว
 */
class DocumentFileHistory
{
    public const VERSION_DIR = 'document-versions';

    private static ?\Illuminate\Contracts\Events\Dispatcher $registeredOn = null;

    /** เรียกจาก AppServiceProvider — ติด hook บน saved event ของโมดูลในทะเบียน (ต่อหนึ่ง event dispatcher) */
    public static function register(): void
    {
        $dispatcher = \Illuminate\Support\Facades\Event::getFacadeRoot();
        if ($dispatcher === null || self::$registeredOn === $dispatcher) {
            return;
        }
        self::$registeredOn = $dispatcher;

        foreach (DocumentCenterRegistry::entries() as $moduleKey => $entry) {
            /** @var Model $model */
            $model = $entry['model'];
            foreach ($entry['files'] as $col => $meta) {
                $dir = $meta['dir'] ?? null;
                $model::saved(function (Model $record) use ($moduleKey, $col, $dir): void {
                    try {
                        self::capture($record, $moduleKey, $col, $dir);
                    } catch (\Throwable $e) {
                        Log::warning('Document file version capture failed: '.$e->getMessage());
                    }
                });
            }
        }
    }

    private static function capture(Model $record, string $moduleKey, string $col, ?string $dir): void
    {
        if (! $record->wasChanged($col) || ! Schema::hasTable('document_file_versions')) {
            return;
        }

        $oldRel = DocumentCenterRegistry::resolveDiskPath((string) $record->getOriginal($col), $dir);
        $newRel = DocumentCenterRegistry::resolveDiskPath((string) $record->getAttribute($col), $dir);
        if ($oldRel === null || $oldRel === $newRel) {
            return;
        }

        $disk = Storage::disk('public');
        $filePath = null;
        $size = null;
        $target = self::VERSION_DIR.'/'.$moduleKey.'/'.$record->getKey().'/'.$col
            .'/'.now()->format('Ymd-His').'_'.basename($oldRel);

        if ($disk->exists($oldRel) && ! $disk->exists($target) && @$disk->copy($oldRel, $target)) {
            $filePath = $target;
            $size = (int) $disk->size($target);
        }

        DocumentFileVersion::create([
            'parent_id' => (int) ($record->getAttribute('parent_id') ?? 0),
            'module_key' => $moduleKey,
            'record_id' => $record->getKey(),
            'file_col' => $col,
            'file_path' => $filePath,
            'original_path' => $oldRel,
            'file_name' => basename($oldRel),
            'size_bytes' => $size,
            'replaced_by' => Auth::check() ? (int) Auth::id() : null,
            'replaced_at' => now(),
        ]);
    }

    public static function logAccess(string $moduleKey, int $recordId, string $col, string $action = DocumentAccessLog::ACTION_DOWNLOAD): void
    {
        if (! Schema::hasTable('document_access_logs')) {
            return;
        }

        try {
            DocumentAccessLog::create([
                'parent_id' => (int) parentId(),
                'module_key' => $moduleKey,
                'record_id' => $recordId,
                'file_col' => $col,
                'user_id' => Auth::check() ? (int) Auth::id() : null,
                'action' => $action,
                'ip' => request() !== null ? request()->ip() : null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Document access log failed: '.$e->getMessage());
        }
    }

    /**
     * ข้อมูลประวัติไฟล์เดียวของ tenant ปัจจุบัน
     *
     * @return array{versions: \Illuminate\Support\Collection, accesses: \Illuminate\Support\Collection}
     */
    public static function for(string $moduleKey, int $recordId, string $col): array
    {
        $parentId = (int) parentId();

        $versions = Schema::hasTable('document_file_versions')
            ? DocumentFileVersion::query()
                ->where('parent_id', $parentId)
                ->where('module_key', $moduleKey)
                ->where('record_id', $recordId)
                ->where('file_col', $col)
                ->latest('id')
                ->get()
            : collect();

        $accesses = Schema::hasTable('document_access_logs')
            ? DocumentAccessLog::query()
                ->where('parent_id', $parentId)
                ->where('module_key', $moduleKey)
                ->where('record_id', $recordId)
                ->where('file_col', $col)
                ->latest('id')
                ->limit(200)
                ->get()
            : collect();

        $userIds = array_merge($versions->pluck('replaced_by')->all(), $accesses->pluck('user_id')->all());
        $userIds = array_values(array_filter(array_unique(array_map('intval', $userIds))));
        $names = empty($userIds)
            ? collect()
            : \App\Models\User::whereIn('id', $userIds)->pluck('name', 'id');

        return ['versions' => $versions, 'accesses' => $accesses, 'userNames' => $names];
    }
}

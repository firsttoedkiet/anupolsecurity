<?php

namespace App\Http\Controllers;

use App\Jobs\RunExportJob;
use App\Models\ExportJob;
use App\Services\Export\ExportRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ExportController extends Controller
{
    /**
     * เริ่มงานส่งออกเบื้องหลัง — module ต้องอยู่ใน whitelist และผู้ใช้มีสิทธิ์ของรายงานนั้น
     */
    public function start(Request $request, string $module)
    {
        $definition = ExportRegistry::get($module);
        if (! $definition) {
            abort(404);
        }

        $user = $request->user();
        if (! $user || ! Gate::check($definition['permission'])) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = ExportJob::create([
            'parent_id' => $this->safeParentId(),
            'user_id' => $user->id,
            'module' => $module,
            'filters' => $definition['filters']($request),
            'status' => ExportJob::STATUS_PENDING,
        ]);

        RunExportJob::dispatch($record->id);

        return redirect()
            ->route('exports.index')
            ->with('success', 'รับคำสั่งส่งออกแล้ว ระบบกำลังสร้างไฟล์เบื้องหลัง ดูสถานะได้ที่ รายการส่งออก');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $parentId = $this->safeParentId();

        $query = ExportJob::query()->latest();
        if ($user->type === 'super admin') {
            // super admin เห็นทั้งหมด
        } elseif ($user->type === 'owner' || $parentId) {
            $query->where('parent_id', $parentId);
        } else {
            $query->where('user_id', $user->id);
        }

        $this->deleteExpiredRecords($user, $parentId);
        $records = $query->limit(50)->get();

        return view('exports.index', [
            'records' => $records,
            'modules' => ExportRegistry::modules(),
        ]);
    }

    public function download(Request $request, int $id)
    {
        $record = ExportJob::find($id);
        if (! $record) {
            abort(404);
        }

        $user = $request->user();
        $parentId = $this->safeParentId();
        $isOwner = (int) $record->user_id === (int) $user->id;
        $isTenantManager = $user->type === 'super admin'
            || ($user->type === 'owner' && (int) $record->parent_id === $parentId);
        if (! $isOwner && ! $isTenantManager) {
            abort(403);
        }

        if (! $record->isDownloadable() || ! Storage::disk('exports')->exists($record->file_path)) {
            return redirect()->route('exports.index')->with('error', 'ไฟล์นี้หมดอายุหรือถูกลบไปแล้ว');
        }

        return Storage::disk('exports')->download($record->file_path, $record->file_name ?: basename($record->file_path));
    }

    private function safeParentId(): int
    {
        if (! \Auth::check()) {
            return 0;
        }

        try {
            return (int) parentId();
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * GC แบบ lazy: ลบไฟล์ + record ที่หมดอายุ (7 วัน) ของ tenant นี้
     */
    private function deleteExpiredRecords($user, int $parentId): void
    {
        try {
            $query = ExportJob::whereNotNull('expires_at')->where('expires_at', '<', now());
            if ($user->type !== 'super admin') {
                $query->where('parent_id', $parentId);
            }

            foreach ($query->limit(20)->get() as $stale) {
                if ($stale->file_path) {
                    Storage::disk('exports')->delete($stale->file_path);
                }
                $stale->delete();
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}

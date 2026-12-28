<?php

namespace App\Http\Controllers;

use App\Support\DocumentCenterRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * TOR SYS-12: ศูนย์รวมเอกสารแนบ (ค้นหา + ดาวน์โหลด signed URL ปลายทางเดียว)
 * ทุกรายการ scope ตาม parent_id ปัจจุบัน และกรองตามสิทธิ์ของแต่ละโมดูล
 */
class DocumentCenterController extends Controller
{
    protected const PER_MODULE_LIMIT = 50;

    public function index(Request $request)
    {
        $user = \Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        $term = trim((string) $request->input('search', ''));
        $moduleFilter = (string) $request->input('module', '');
        $parentId = parentId();

        $rows = [];
        $moduleOptions = [];

        foreach (DocumentCenterRegistry::entries() as $key => $entry) {
            if (! $user->can($entry['perm'])) {
                continue;
            }

            $moduleOptions[$key] = $entry['label'];
            if ($moduleFilter !== '' && $moduleFilter !== $key) {
                continue;
            }

            $model = $entry['model'];
            $fileCols = array_keys($entry['files']);
            $rowsForModule = $model::query()
                ->where('parent_id', $parentId)
                ->where(function ($q) use ($fileCols) {
                    foreach ($fileCols as $col) {
                        $q->orWhere(function ($qq) use ($col) {
                            $qq->whereNotNull($col)->where($col, '<>', '');
                        });
                    }
                })
                ->when($term !== '', function ($q) use ($term, $entry) {
                    $like = '%'.addcslashes($term, '%_\\').'%';
                    $q->where(function ($qq) use ($like, $term, $entry) {
                        $qq->where('id', (int) $term);
                        foreach ($entry['search'] ?? [] as $col) {
                            $qq->orWhere($col, 'like', $like);
                        }
                    });
                })
                ->orderByDesc('id')
                ->limit(self::PER_MODULE_LIMIT)
                ->get();

            foreach ($rowsForModule as $record) {
                foreach ($entry['files'] as $col => $meta) {
                    $rel = DocumentCenterRegistry::resolveDiskPath($record->{$col} ?? null, $meta['dir']);
                    if ($rel === null) {
                        continue;
                    }

                    $rows[] = [
                        'module' => $key,
                        'module_label' => $entry['label'],
                        'record_id' => $record->id,
                        'record_label' => DocumentCenterRegistry::recordLabel($key, $record),
                        'file_col' => $col,
                        'file_title' => $meta['title'],
                        'file_name' => basename($rel),
                        'exists' => Storage::disk('public')->exists($rel),
                        'date' => $record->updated_at ?? $record->created_at,
                    ];
                }
            }
        }

        usort($rows, fn ($a, $b) => strcmp((string) $b['date'], (string) $a['date']));

        return view('documents.index', compact('rows', 'moduleOptions', 'term'));
    }

    public function download(Request $request)
    {
        $user = \Auth::user();
        $key = (string) $request->input('e', '');
        $col = (string) $request->input('f', '');
        $id = (int) $request->input('r', 0);

        $entry = DocumentCenterRegistry::entry($key);
        if (! $user || ! $entry || ! isset($entry['files'][$col]) || ! $user->can($entry['perm'])) {
            return redirect()->route('documents.index')->with('error', __('Permission Denied.'));
        }

        $model = $entry['model'];
        $record = $model::query()->where('parent_id', parentId())->find($id);
        if (! $record) {
            return redirect()->route('documents.index')->with('error', __('No records found.'));
        }

        $meta = $entry['files'][$col];
        $rel = DocumentCenterRegistry::resolveDiskPath($record->{$col} ?? null, $meta['dir']);
        if ($rel === null || ! Storage::disk('public')->exists($rel)) {
            return redirect()->route('documents.index')->with('error', __('File not found.'));
        }

        // TOR SYS-12: ทุกการดาวน์โหลดผ่าน signed route (หมดอายุตาม config/uploads.php)
        return Storage::disk('public')->download($rel, basename($rel));
    }
}

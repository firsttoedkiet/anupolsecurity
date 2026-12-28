<?php

namespace App\Http\Controllers;

use App\Models\ApprovalDecision;
use App\Services\ApprovalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * กล่องรออนุมัติรวม (TOR SYS-04) — read-through จากสถานะจริงของแต่ละโมดูล
 */
class ApprovalInboxController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);

        $items = ApprovalService::pendingItems($user, (int) parentId());

        $moduleFilter = trim((string) $request->query('module', ''));
        $counts = [];
        foreach ($items as $item) {
            $counts[$item['module']] = ($counts[$item['module']] ?? 0) + 1;
        }

        $recent = ApprovalDecision::query()
            ->where('parent_id', parentId())
            ->with('decider')
            ->latest('id')
            ->limit(15)
            ->get();

        return view('approval-inbox.index', [
            'items' => $moduleFilter === '' ? $items : array_values(array_filter($items, function (array $i) use ($moduleFilter): bool {
                return $i['module'] === $moduleFilter;
            })),
            'counts' => $counts,
            'moduleFilter' => $moduleFilter,
            'modules' => ApprovalService::modules(),
            'recent' => $recent,
        ]);
    }

    public function decide(Request $request, string $module, string $id): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:approve,reject',
            'reason' => 'nullable|string|max:2000',
        ]);

        $result = ApprovalService::decide(
            Auth::user(),
            $module,
            $id,
            $validated['action'],
            $validated['reason'] ?? null
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => $result['ok'] ? 'success' : 'error',
                'message' => $result['message'],
            ], $result['ok'] ? 200 : 422);
        }

        return $result['ok']
            ? redirect()->route('approval-inbox.index')->with('success', $result['message'])
            : redirect()->route('approval-inbox.index')->with('error', $result['message']);
    }
}

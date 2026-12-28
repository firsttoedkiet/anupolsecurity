<?php

namespace App\Http\Controllers;

use App\Models\ApprovalDelegate;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * มอบหมายสิทธิ์อนุมัติชั่วคราว (TOR SYS-04) — จัดการได้เฉพาะของตนเอง
 */
class ApprovalDelegateController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $parentId = (int) parentId();

        $mine = ApprovalDelegate::query()
            ->where('parent_id', $parentId)
            ->where('from_user_id', $user->id)
            ->with('toUser')
            ->latest('id')
            ->get();

        $received = ApprovalDelegate::query()
            ->where('parent_id', $parentId)
            ->where('to_user_id', $user->id)
            ->with('fromUser')
            ->latest('id')
            ->get();

        $candidates = User::query()
            ->where('parent_id', $parentId)
            ->where('id', '!=', $user->id)
            ->where('is_active', 1)
            ->orderBy('name')
            ->limit(300)
            ->get(['id', 'name', 'type']);

        return view('approval-delegate.index', [
            'mine' => $mine,
            'received' => $received,
            'candidates' => $candidates,
            'modules' => ApprovalService::modules(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $parentId = (int) parentId();

        $validator = \Validator::make($request->all(), [
            'to_user_id' => 'required|integer',
            'starts_at' => 'nullable|date',
            'ends_at' => 'required|date|after:starts_at',
            'modules' => 'nullable|array',
            'modules.*' => 'string',
            'note' => 'nullable|string|max:500',
        ]);
        if ($validator->fails()) {
            return redirect()->route('approval-delegate.index')->with('error', $validator->getMessageBag()->first());
        }

        $target = User::query()
            ->where('parent_id', $parentId)
            ->whereKey((int) $request->to_user_id)
            ->first();
        if (! $target || (int) $target->id === (int) $user->id) {
            return redirect()->route('approval-delegate.index')->with('error', __('ไม่พบผู้ใช้ที่มอบหมาย หรือมอบให้ตนเองไม่ได้'));
        }

        $modules = array_values(array_intersect(
            (array) $request->input('modules', []),
            array_keys(ApprovalService::modules())
        ));

        ApprovalDelegate::create([
            'parent_id' => $parentId,
            'from_user_id' => (int) $user->id,
            'to_user_id' => (int) $target->id,
            'modules' => empty($modules) ? null : $modules,
            'starts_at' => $request->filled('starts_at') ? $request->starts_at : null,
            'ends_at' => $request->ends_at,
            'note' => $request->note,
        ]);

        return redirect()->route('approval-delegate.index')->with('success', __('มอบหมายสิทธิ์อนุมัติเรียบร้อย'));
    }

    public function destroy(string $id): RedirectResponse
    {
        $user = Auth::user();

        $delegate = ApprovalDelegate::query()
            ->where('parent_id', parentId())
            ->whereKey((int) $id)
            ->first();

        if (! $delegate) {
            return redirect()->route('approval-delegate.index')->with('error', __('ไม่พบการมอบหมาย'));
        }

        if ((int) $delegate->from_user_id !== (int) $user->id && $user->type !== 'super admin') {
            return redirect()->route('approval-delegate.index')->with('error', __('ยกเลิกได้เฉพาะของตนเอง'));
        }

        $delegate->delete();

        return redirect()->route('approval-delegate.index')->with('success', __('ยกเลิกการมอบหมายเรียบร้อย'));
    }
}

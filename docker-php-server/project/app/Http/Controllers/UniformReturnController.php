<?php

namespace App\Http\Controllers;

use App\Models\StockItem;
use App\Models\UniformReturn;
use App\Models\User;
use App\Services\UniformReturnService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class UniformReturnController extends Controller
{
    public function __construct(
        protected UniformReturnService $uniformReturnService
    ) {
    }

    protected function canAccess(): bool
    {
        $user = Auth::user();

        return (bool) ($user && (
            $user->can('manage stock')
            || $user->can('create stock movement')
            || $user->can('approve uniform buyback')
            || $user->can('verify 3way match')
            || $user->can('manage expense')
            || $user->can('manage purchase tax report')
        ));
    }

    protected function canFinance(): bool
    {
        $user = Auth::user();

        return (bool) ($user && (
            $user->can('verify 3way match')
            || $user->can('manage expense')
            || $user->can('manage purchase tax report')
        ));
    }

    public function index()
    {
        // Requesters only see their own returns: the list carries prices and payout details.
        $ownOnly = !$this->canAccess();
        if ($ownOnly && !Auth::user()?->can('manage stock requisition')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $returns = UniformReturn::with(['guardUser', 'stockItem', 'secondHandStockItem'])
            ->where('parent_id', parentId())
            ->when($ownOnly, fn ($query) => $query->where('guard_user_id', Auth::id()))
            ->orderByDesc('returned_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('uniform-return.index', compact('returns'));
    }

    public function create()
    {
        if (!Auth::user()?->can('manage stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $users = User::where('parent_id', $parentId)
            ->orWhere('id', $parentId)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();

        $stockItems = StockItem::where('parent_id', $parentId)
            ->orderBy('name')
            ->get();

        $minMonths = (int) config('warehouse.uniform_return_min_months', 0);

        return view('uniform-return.create', compact('users', 'stockItems', 'minMonths'));
    }

    public function store(Request $request)
    {
        if (!$this->canAccess()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        // Legacy direct-store route bypassed the 5-stage buyback approval & intake workflow.
        return redirect()
            ->route('uniform-return.create')
            ->with('error', __('กรุณาใช้แบบฟอร์มรับซื้อคืนชุดตามขั้นตอน 5 ขั้นตอน (ไม่สามารถบันทึกรับเข้าสต็อกข้ามขั้นตอนอนุมัติได้)'));
    }

    public function show(UniformReturn $uniformReturn)
    {
        $isOwnerGuard = Auth::check() && (int) $uniformReturn->guard_user_id === (int) Auth::id();
        if (!$this->canAccess() && !$isOwnerGuard) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ((int) $uniformReturn->parent_id !== (int) parentId()) {
            abort(404);
        }

        $uniformReturn->load(['guardUser', 'stockItem', 'secondHandStockItem', 'creator']);

        return view('uniform-return.show', compact('uniformReturn'));
    }

    public function settle($id)
    {
        if (!$this->canFinance()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $return = UniformReturn::where('parent_id', parentId())->findOrFail($id);

        if (
            $return->approval_status !== 'approved'
            || $return->warehouse_intake_status !== 'received'
            || $return->finance_review_status !== 'paid'
        ) {
            return redirect()
                ->route('uniform-return.show', $return->id)
                ->with('error', __('ไม่สามารถปิดสถานะบัญชีข้ามขั้นตอนได้ กรุณาดำเนินการผ่านขั้นตอนอนุมัติ รับเข้าสต็อกมือสอง และการเงินให้ครบถ้วน'));
        }

        $this->uniformReturnService->settle($return);

        return redirect()->route('uniform-return.show', $return->id)->with('success', __('อัปเดตสถานะส่งบัญชีเรียบร้อยแล้ว'));
    }
}

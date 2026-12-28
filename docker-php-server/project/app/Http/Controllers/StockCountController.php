<?php

namespace App\Http\Controllers;

use App\Models\StockCount;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockCountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class StockCountController extends Controller
{
    public function __construct(
        protected StockCountService $stockCountService
    ) {
    }

    protected function canManage(): bool
    {
        $user = Auth::user();

        return $user && ($user->can('manage stock') || $user->can('count stock') || $user->can('verify stock count'));
    }

    public function index()
    {
        if (!$this->canManage()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $counts = StockCount::with(['warehouse', 'warehouseKeeper', 'counter', 'verifier'])
            ->where('parent_id', parentId())
            ->orderByDesc('count_date')
            ->orderByDesc('id')
            ->paginate(20);

        return view('stock-count.index', compact('counts'));
    }

    public function create()
    {
        if (!Auth::user()->can('manage stock') && !Auth::user()->can('count stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $warehouses = Warehouse::forDropdown();
        $users = User::where('parent_id', $parentId)
            ->orWhere('id', $parentId)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();

        return view('stock-count.create', compact('warehouses', 'users'));
    }

    public function store(Request $request)
    {
        if (!Auth::user()->can('manage stock') && !Auth::user()->can('count stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'count_date' => 'required|date',
            'warehouse_keeper_id' => 'nullable|exists:users,id',
            'freeze_stock_movements' => 'sometimes|boolean',
        ]);

        $count = $this->stockCountService->createCount(
            (int) $validated['warehouse_id'],
            $validated['count_date'],
            isset($validated['warehouse_keeper_id']) ? (int) $validated['warehouse_keeper_id'] : null,
            (int) parentId(),
            (int) Auth::id(),
            $request->boolean('freeze_stock_movements')
        );

        return redirect()->route('stock-count.show', $count->id)->with('success', __('สร้างใบตรวจนับสต็อกเรียบร้อยแล้ว'));
    }

    public function show(StockCount $stockCount)
    {
        if (!$this->canManage()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ((int) $stockCount->parent_id !== (int) parentId()) {
            abort(404);
        }

        $stockCount->load(['warehouse', 'warehouseKeeper', 'counter', 'verifier', 'items.stockItem']);

        return view('stock-count.show', compact('stockCount'));
    }

    public function countForm($id)
    {
        if (!Auth::user()->can('count stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $stockCount = StockCount::with(['warehouse', 'items.stockItem'])
            ->where('parent_id', parentId())
            ->findOrFail($id);

        if (!in_array($stockCount->status, ['draft', 'recount', 'rejected'], true)) {
            return redirect()->route('stock-count.show', $stockCount->id)->with('error', __('ใบตรวจนับนี้ไม่อยู่ในสถานะให้นับสินค้า'));
        }

        return view('stock-count.count', compact('stockCount'));
    }

    public function count(Request $request, $id)
    {
        if (!Auth::user()->can('count stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $stockCount = StockCount::where('parent_id', parentId())->findOrFail($id);

        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.counted_qty' => 'required|integer|min:0',
            'items.*.item_condition' => 'nullable|in:new,second_hand,repair',
            'items.*.adjustment_reason' => 'nullable|string|max:1000',
        ]);

        try {
            $this->stockCountService->recordCount($stockCount, $validated['items'], (int) Auth::id());

            return redirect()->route('stock-count.show', $stockCount->id)->with('success', __('บันทึกผลตรวจนับเรียบร้อยแล้ว รอผู้ตรวจสอบระดับ 2 ยืนยัน'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function verify($id)
    {
        if (!Auth::user()->can('verify stock count')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $stockCount = StockCount::where('parent_id', parentId())->findOrFail($id);

        try {
            $this->stockCountService->verify($stockCount, (int) Auth::id());

            return redirect()->route('stock-count.show', $stockCount->id)->with('success', __('ยืนยันผลตรวจนับและปรับยอดสต็อกเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function reject(Request $request, $id)
    {
        if (!Auth::user()->can('verify stock count')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'reject_reason' => 'required|string|max:2000',
        ]);

        $stockCount = StockCount::where('parent_id', parentId())->findOrFail($id);

        try {
            $this->stockCountService->reject($stockCount, (int) Auth::id(), $validated['reject_reason']);

            return redirect()->route('stock-count.show', $stockCount->id)->with('success', __('ส่งกลับใบตรวจนับให้นับใหม่เรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}

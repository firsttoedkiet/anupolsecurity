<?php

namespace App\Http\Controllers;

use App\Exports\StockCountHistoryExport;
use App\Models\StockCount;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\StockRequisition;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockCountService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Maatwebsite\Excel\Facades\Excel;

class StockCountController extends Controller
{
    public function __construct(
        protected StockCountService $stockCountService
    ) {
    }

    protected function canManage(): bool
    {
        $user = Auth::user();

        return $user && (
            $user->can('manage stock')
            || $user->can('count stock')
            || $user->can('verify stock count')
            || $user->can('approve stock count')
            || $this->canRecordAccounting()
        );
    }

    protected function canRecordAccounting(): bool
    {
        return Auth::user()->can('verify 3way match') || Auth::user()->can('manage expense');
    }

    public function recordAccounting(Request $request, $id)
    {
        if (!$this->canRecordAccounting()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validated = $request->validate(['accounting_ref' => 'required|string|max:100']);
        $count = StockCount::where('parent_id', parentId())->findOrFail($id);

        try {
            $this->stockCountService->recordAccounting($count, (int) Auth::id(), $validated['accounting_ref']);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('stock-count.show', $count->id)->with('success', __('บันทึกเลขอ้างอิงบัญชีแล้ว'));
    }

    public function index(Request $request)
    {
        if (!$this->canManage()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $counts = $this->filteredCounts($request)
            ->with(['warehouse', 'warehouseKeeper', 'counter', 'verifier', 'items', 'coCounters'])
            ->paginate(20)
            ->withQueryString();
        $warehouses = Warehouse::where('parent_id', parentId())->orderBy('name')->pluck('name', 'id');
        $users = $this->companyUsers();

        return view('stock-count.index', compact('counts', 'warehouses', 'users'));
    }

    public function exportHistory(Request $request)
    {
        if (!$this->canManage()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $counts = $this->filteredCounts($request)
            ->with(['warehouse', 'verifier', 'approver', 'items', 'coCounters', 'histories.actor'])
            ->withCount('items')
            ->get();

        return Excel::download(new StockCountHistoryExport($counts), 'stock_count_history_' . now()->format('Ymd_His') . '.xlsx');
    }

    /** ตัวกรองเดียวกันทั้งหน้ารายการและไฟล์ส่งออก */
    private function filteredCounts(Request $request): Builder
    {
        $filters = $request->validate([
            'warehouse_id' => 'nullable|integer',
            'cycle_type' => 'nullable|in:' . implode(',', array_keys(StockCount::$cycleTypes)),
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'user_id' => 'nullable|integer',
            'status' => 'nullable|in:' . implode(',', array_keys(StockCount::$statuses)),
            'has_variance' => 'nullable|boolean',
        ]);
        $userId = (int) ($filters['user_id'] ?? 0);

        return StockCount::where('parent_id', parentId())
            ->when($filters['warehouse_id'] ?? null, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($filters['cycle_type'] ?? null, fn ($q, $type) => $q->where('cycle_type', $type))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('count_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('count_date', '<=', $date))
            // รวมคนที่นับหรือร่วมนับในรอบก่อนหน้าที่ถูกนับซ้ำแล้ว
            ->when($userId, fn ($q) => $q->where(fn ($q) => $q->where('counted_by', $userId)
                ->orWhereHas('coCounters', fn ($c) => $c->where('users.id', $userId))
                ->orWhereHas('histories', fn ($h) => $h->where('action', 'counted')
                    ->where(fn ($h) => $h->where('actor_id', $userId)->orWhereJsonContains('co_counter_ids', $userId)))))
            ->when($filters['has_variance'] ?? null, fn ($q) => $q->whereHas('items', fn ($i) => $i->whereNotNull('counted_qty')->where('diff_qty', '!=', 0)))
            ->orderByDesc('count_date')
            ->orderByDesc('id');
    }

    /** @return array<int, string> */
    private function companyUsers(): array
    {
        return User::where(fn ($q) => $q->where('parent_id', parentId())->orWhere('id', parentId()))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    public function create()
    {
        if (!Auth::user()->can('manage stock') && !Auth::user()->can('count stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $warehouses = Warehouse::forDropdown();
        $users = $this->companyUsers();

        $stockItems = StockItem::where('parent_id', $parentId)
            ->whereNotNull('warehouse_id')
            ->orderBy('name')
            ->get(['id', 'warehouse_id', 'equipment_code', 'name', 'size', 'quantity']);

        return view('stock-count.create', compact('warehouses', 'users', 'stockItems'));
    }

    public function store(Request $request)
    {
        if (!Auth::user()->can('manage stock') && !Auth::user()->can('count stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        // WPF-05: เลือกทุกคลังได้ ระบบจะสร้างใบตรวจนับแยกให้คลังละหนึ่งใบ
        $allWarehouses = $request->input('warehouse_id') === 'all';
        $validated = $request->validate([
            'warehouse_id' => $allWarehouses ? 'required' : 'required|exists:warehouses,id',
            'count_scope' => 'nullable|in:all,selected',
            'count_date' => 'required|date',
            'count_time' => 'nullable|date_format:H:i',
            'warehouse_keeper_id' => 'nullable|exists:users,id',
            'stock_item_ids' => 'nullable|array',
            'stock_item_ids.*' => 'integer',
            'cycle_type' => 'nullable|in:' . implode(',', array_keys(StockCount::$cycleTypes)),
            'cycle_label' => 'nullable|string|max:100',
            'co_counter_ids' => 'nullable|array',
            'co_counter_ids.*' => 'integer|exists:users,id',
        ]);

        $selectedIds = array_map('intval', $validated['stock_item_ids'] ?? []);
        $scope = $validated['count_scope'] ?? null;
        if ($allWarehouses || $scope === 'all') {
            $selectedIds = [];
        } elseif ($scope === 'selected' && $selectedIds === []) {
            return redirect()->back()->with('error', __('กรุณาเลือกสินค้าที่จะนับอย่างน้อย 1 รายการ'))->withInput();
        }

        $cutoffAt = now();
        if (!empty($validated['count_time'])) {
            $cutoffAt = Carbon::parse($validated['count_date'] . ' ' . $validated['count_time']);
            // เผื่อเวลาที่ใช้กรอกฟอร์ม เวลาที่ผ่านไปไม่นานถือเป็นตัดยอดทันที
            if ($cutoffAt->lt(now()->subMinutes(30))) {
                return redirect()->back()->with('error', __('เวลาตัดยอดต้องไม่ย้อนหลัง เพราะคลังอาจมีรับ–จ่ายไปแล้ว'))->withInput();
            }
            $cutoffAt = $cutoffAt->max(now());
        }

        $create = fn (int $warehouseId) => $this->stockCountService->createCount(
            $warehouseId,
            $validated['count_date'],
            isset($validated['warehouse_keeper_id']) ? (int) $validated['warehouse_keeper_id'] : null,
            (int) parentId(),
            (int) Auth::id(),
            true, // Flow 04: ระงับรับ–จ่ายจนปิดใบนับ เพื่อให้ผลนับเทียบกับยอด ณ เวลาตัดยอด
            $selectedIds,
            $cutoffAt,
            $validated['cycle_type'] ?? null,
            $validated['cycle_label'] ?? null,
            $validated['co_counter_ids'] ?? []
        );

        try {
            if ($allWarehouses) {
                $warehouseIds = Warehouse::where('parent_id', parentId())
                    ->whereIn('id', StockItem::where('parent_id', parentId())->whereNotNull('warehouse_id')->select('warehouse_id'))
                    ->orderBy('id')
                    ->pluck('id');
                if ($warehouseIds->isEmpty()) {
                    return redirect()->back()->with('error', __('ไม่พบคลังที่มีสินค้าให้ตรวจนับ'))->withInput();
                }
                DB::transaction(fn () => $warehouseIds->each(function ($id) use ($create) {
                    $create((int) $id);
                }));

                return redirect()->route('stock-count.index')->with('success', __('สร้างใบตรวจนับแล้ว :count ใบ ครบทุกคลังที่มีสินค้า', ['count' => $warehouseIds->count()]));
            }
            $count = $create((int) $validated['warehouse_id']);
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }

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

        $stockCount->load(['warehouse', 'warehouseKeeper', 'counter', 'verifier', 'approver', 'holder', 'accountant', 'faultyRequisition', 'varianceExplainer', 'items.stockItem', 'coCounters', 'histories.actor']);

        $varianceItems = $stockCount->items->filter(
            fn ($it) => $it->counted_qty !== null && (int) $it->diff_qty !== 0
        );
        $hasVariance = $varianceItems->isNotEmpty();

        $varianceMovements = collect();
        $varianceRequisitions = collect();
        $varianceStockItemIds = $varianceItems->pluck('stock_item_id')->unique()->values()->all();
        if (!empty($varianceStockItemIds)) {
            $varianceRequisitions = StockRequisition::where('parent_id', parentId())
                ->whereIn('status', ['approved', 'partially_disbursed', 'disbursed', 'completed'])
                ->whereHas('items', fn ($q) => $q->whereIn('stock_item_id', $varianceStockItemIds))
                ->orderByDesc('id')
                ->limit(50)
                ->pluck('requisition_no', 'id');
            $varianceMovements = StockMovement::with(['stockItem', 'stockRequisition.items', 'goodsReceipt', 'creator'])
                ->where('parent_id', parentId())
                ->whereIn('stock_item_id', $varianceStockItemIds)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(50)
                ->get()
                ->groupBy('stock_item_id');
        }

        $canRecordAccounting = $this->canRecordAccounting();
        $canViewCost = $canRecordAccounting || Auth::user()->can('view stock cost price');

        return view('stock-count.show', compact('stockCount', 'hasVariance', 'varianceMovements', 'varianceRequisitions', 'canRecordAccounting', 'canViewCost'));
    }

    public function countForm($id)
    {
        if (!Auth::user()->can('count stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $stockCount = StockCount::with(['warehouse', 'items.stockItem', 'coCounters'])
            ->where('parent_id', parentId())
            ->findOrFail($id);

        if (!in_array($stockCount->status, ['draft', 'recount', 'rejected'], true)) {
            return redirect()->route('stock-count.show', $stockCount->id)->with('error', __('ใบตรวจนับนี้ไม่อยู่ในสถานะให้นับสินค้า'));
        }

        $coCounterOptions = array_diff_key($this->companyUsers(), array_flip(array_filter([(int) Auth::id(), $stockCount->warehouse_keeper_id])));

        return view('stock-count.count', compact('stockCount', 'coCounterOptions'));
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
            'items.*.lot_no' => 'nullable|string|max:255',
            'co_counter_ids' => 'nullable|array',
            'co_counter_ids.*' => 'integer|exists:users,id',
            'evidence_file' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        try {
            $updatedCount = $this->stockCountService->recordCount(
                $stockCount,
                $validated['items'],
                (int) Auth::id(),
                $request->has('co_counter_ids') ? ($validated['co_counter_ids'] ?? []) : null
            );

            if ($request->hasFile('evidence_file') && Schema::hasColumn('stock_counts', 'evidence_path')) {
                $path = $request->file('evidence_file')->store('stock-counts', 'public');
                $updatedCount->evidence_path = $path;
                $updatedCount->save();
            }

            return redirect()->route('stock-count.show', $stockCount->id)->with('success', $updatedCount->needsVarianceExplanation()
                ? __('บันทึกผลตรวจนับแล้ว พบผลต่าง กรุณาแจ้งสาเหตุและจำนวนที่ขอปรับ')
                : __('บันทึกผลตรวจนับเรียบร้อยแล้ว นับตรงกับระบบ จบการตรวจนับ'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function verify($id)
    {
        if (!Auth::user()->can('verify stock count')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $stockCount = StockCount::with('items')->where('parent_id', parentId())->findOrFail($id);

        $hasVariance = $stockCount->items->contains(
            fn ($it) => $it->counted_qty !== null && (int) $it->diff_qty !== 0
        );
        if ($hasVariance) {
            return redirect()
                ->route('stock-count.show', $stockCount->id)
                ->with('error', __('ใบตรวจนับมีผลต่าง ต้องผ่านการทวนสอบ (ขั้นที่ 2) และอนุมัติปรับยอด (ขั้นที่ 3) ตามขั้นตอน 3 ระดับ'));
        }

        try {
            $this->stockCountService->verify($stockCount, (int) Auth::id());

            return redirect()->route('stock-count.show', $stockCount->id)->with('success', __('ยืนยันผลตรวจนับเรียบร้อยแล้ว'));
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function cancel(Request $request, $id)
    {
        if (!Auth::user()->can('verify stock count') && !Auth::user()->can('approve stock count')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate(['cancel_reason' => 'required|string|max:1500']);
        $stockCount = StockCount::where('parent_id', parentId())->findOrFail($id);

        try {
            $this->stockCountService->cancel($stockCount, (int) Auth::id(), $validated['cancel_reason']);

            return redirect()->route('stock-count.show', $stockCount->id)->with('success', __('ยกเลิกใบตรวจนับแล้ว'));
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

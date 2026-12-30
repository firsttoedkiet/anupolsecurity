<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\StockCategory;
use App\Models\StockItem;
use App\Models\Vendor;
use App\Models\VendorItemPrice;
use App\Services\Warehouse\VendorPriceComparisonService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class VendorController extends Controller
{
    public function __construct(private readonly VendorPriceComparisonService $priceComparison)
    {
    }

    protected function canManage(): bool
    {
        $user = Auth::user();

        return $user && ($user->can('manage vendor selection') || $user->can('manage purchase order'));
    }

    protected function canCreate(): bool
    {
        $user = Auth::user();

        return $user && ($user->can('create vendor selection') || $user->can('create purchase order'));
    }

    protected function canEdit(): bool
    {
        $user = Auth::user();

        return $user && ($user->can('edit vendor selection') || $user->can('edit purchase order'));
    }

    protected function canDelete(): bool
    {
        $user = Auth::user();

        return $user && ($user->can('delete vendor selection') || $user->can('delete purchase order'));
    }

    protected function canViewPrices(): bool
    {
        $user = Auth::user();

        return $user && ($user->can('view stock cost price') || $user->can('create purchase order'));
    }

    public function index(Request $request)
    {
        if (!$this->canManage()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $query = Vendor::forParent()->withCount(['itemPrices', 'purchaseOrders']);

        if ($request->filled('search')) {
            $keyword = trim((string) $request->search);
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('code', 'like', "%{$keyword}%")
                    ->orWhere('tax_id', 'like', "%{$keyword}%")
                    ->orWhere('phone', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', (bool) $request->is_active);
        }

        $vendors = $query->orderBy('name')->paginate(20)->appends($request->query());

        return view('vendor.index', compact('vendors'));
    }

    public function create()
    {
        if (!$this->canCreate()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $suggestedCode = Vendor::generateCode(parentId());

        return view('vendor.create', compact('suggestedCode'));
    }

    public function store(Request $request)
    {
        if (!$this->canCreate()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'tax_id' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'credit_terms' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['parent_id'] = parentId();
        $validated['is_active'] = $request->has('is_active') ? (bool) $request->boolean('is_active') : true;

        $vendor = Vendor::create($validated);

        return redirect()->route('vendor.show', $vendor->id)->with('success', __('บันทึกข้อมูลผู้ขายเรียบร้อยแล้ว'));
    }

    public function show(Vendor $vendor)
    {
        if (!$this->canManage()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ((int) $vendor->parent_id !== (int) parentId()) {
            abort(404);
        }

        $canViewCost = $this->canViewPrices();

        $itemPrices = $vendor->itemPrices()
            ->with('stockItem')
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->get();

        $purchaseOrders = Schema::hasColumn('purchase_orders', 'vendor_id')
            ? PurchaseOrder::with('items')
                ->where('parent_id', parentId())
                ->where('vendor_id', $vendor->id)
                ->orderByDesc('order_date')
                ->orderByDesc('id')
                ->get()
            : collect();

        $canManagePrices = $this->canManagePrices() && $vendor->is_active;
        $priceItems = $canManagePrices
            ? StockItem::where('parent_id', parentId())->condition('new')->orderBy('name')->get()->keyBy('id')->map(fn (StockItem $item) => $item->equipment_code . ' ' . $item->documentName())
            : collect();

        return view('vendor.show', compact('vendor', 'itemPrices', 'purchaseOrders', 'canViewCost', 'canManagePrices', 'priceItems'));
    }

    public function edit(Vendor $vendor)
    {
        if (!$this->canEdit()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ((int) $vendor->parent_id !== (int) parentId()) {
            abort(404);
        }

        return view('vendor.edit', compact('vendor'));
    }

    public function update(Request $request, Vendor $vendor)
    {
        if (!$this->canEdit()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ((int) $vendor->parent_id !== (int) parentId()) {
            abort(404);
        }

        $validated = $request->validate([
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'tax_id' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'credit_terms' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $vendor->update($validated);

        return redirect()->route('vendor.show', $vendor->id)->with('success', __('อัปเดตข้อมูลผู้ขายเรียบร้อยแล้ว'));
    }

    public function destroy(Vendor $vendor)
    {
        if (!$this->canDelete()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ((int) $vendor->parent_id !== (int) parentId()) {
            abort(404);
        }

        $vendor->delete();

        return redirect()->route('vendor.index')->with('success', __('ลบข้อมูลผู้ขายเรียบร้อยแล้ว'));
    }

    /**
     * WH-02: JSON endpoint returning latest vendor unit_price & effective_date for PO auto-fill.
     */
    public function itemPrice(Vendor $vendor, StockItem $stockItem): JsonResponse
    {
        if (!$this->canViewPrices()) {
            return response()->json(['message' => 'Permission Denied.'], 403);
        }

        $parentId = (int) parentId();
        if ((int) $vendor->parent_id !== $parentId || (int) $stockItem->parent_id !== $parentId) {
            return response()->json(['message' => 'Not Found.'], 404);
        }

        $latestPrice = VendorItemPrice::query()
            ->where('parent_id', $parentId)
            ->where('vendor_id', $vendor->id)
            ->where('stock_item_id', $stockItem->id)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->first();

        if (!$latestPrice) {
            return response()->json([
                'vendor_id' => $vendor->id,
                'stock_item_id' => $stockItem->id,
                'unit_price' => null,
                'effective_date' => null,
            ]);
        }

        return response()->json([
            'vendor_id' => $vendor->id,
            'stock_item_id' => $stockItem->id,
            'unit_price' => (float) $latestPrice->unit_price,
            'effective_date' => $latestPrice->effective_date?->format('Y-m-d'),
            'purchase_order_id' => $latestPrice->purchase_order_id,
            'note' => $latestPrice->note,
        ]);
    }

    protected function canManagePrices(): bool
    {
        return $this->canViewPrices() && Auth::user()->canAny(['create vendor selection', 'edit vendor selection', 'create purchase order']);
    }

    public function priceComparisonPage(Request $request)
    {
        if (!$this->canViewPrices()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $filters = $request->validate(['stock_item_id' => 'nullable|integer', 'category_id' => 'nullable|integer']);
        $parentId = (int) parentId();
        $stockItem = empty($filters['stock_item_id']) ? null : StockItem::where('parent_id', $parentId)->findOrFail($filters['stock_item_id']);
        $range = $this->priceRange($request);
        // ของมือสองไม่ได้ซื้อจากผู้ขาย จึงให้เลือกเฉพาะมือหนึ่ง
        $newItems = StockItem::where('parent_id', $parentId)->condition('new')->orderBy('name')->get();
        $label = fn (StockItem $item) => $item->equipment_code . ' ' . $item->documentName();

        return view('vendor.price-comparison', [
            'categories' => StockCategory::forCompany($parentId)->whereIn('id', $newItems->pluck('category_id'))->orderBy('name')->pluck('name', 'id'),
            'stockItems' => $newItems->when($filters['category_id'] ?? null, fn ($items, $id) => $items->where('category_id', $id))->keyBy('id')->map($label),
            'stockItem' => $stockItem,
            'range' => $range,
            'summary' => $stockItem ? $this->priceComparison->getComparisonSummary($parentId, $stockItem, $range) : null,
            'series' => $stockItem ? $this->priceComparison->getPriceTrendSeries($parentId, $stockItem, $range) : [],
            'observations' => $stockItem ? $this->priceComparison->observations($parentId, $stockItem, $range) : collect(),
            'canManagePrices' => $this->canManagePrices(),
            'canViewVendors' => $this->canManage(),
            'priceVendors' => Vendor::forDropdown($parentId),
            'priceItems' => $newItems->keyBy('id')->map($label),
        ]);
    }

    public function priceComparisonData(Request $request, StockItem $stockItem): JsonResponse
    {
        if (!$this->canViewPrices()) {
            return response()->json(['message' => 'Permission Denied.'], 403);
        }
        $parentId = (int) parentId();
        abort_if((int) $stockItem->parent_id !== $parentId, 404);
        $range = $this->priceRange($request);

        return response()->json([
            'stock_item_id' => $stockItem->id,
            'range' => $range,
            'summary' => $this->priceComparison->getComparisonSummary($parentId, $stockItem, $range),
            'series' => $this->priceComparison->getPriceTrendSeries($parentId, $stockItem, $range),
        ]);
    }

    public function storeItemPrice(Request $request)
    {
        if (!$this->canManagePrices()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $inCompany = fn (string $table) => Rule::exists($table, 'id')->where('parent_id', parentId());
        $validator = Validator::make($request->all(), [
            'vendor_id' => ['required', $inCompany('vendors')],
            'stock_item_id' => ['required', $inCompany('stock_items')],
            'unit_price' => 'required|numeric|min:0.01|max:9999999999.99',
            'effective_date' => 'required|date|before_or_equal:today',
            'note' => 'nullable|string|max:500',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        VendorItemPrice::create($validator->validated() + ['parent_id' => parentId()]);

        return redirect()->back()->with('success', __('บันทึกราคาผู้ขายแล้ว'));
    }

    public function destroyItemPrice(VendorItemPrice $vendorItemPrice)
    {
        if (!$this->canManagePrices()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        abort_if((int) $vendorItemPrice->parent_id !== (int) parentId(), 404);
        abort_if($vendorItemPrice->purchase_order_id !== null, 422, __('ราคาที่มาจากใบสั่งซื้อลบไม่ได้'));

        $vendorItemPrice->delete();

        return redirect()->back()->with('success', __('ลบราคาแล้ว'));
    }

    private function priceRange(Request $request): string
    {
        $range = (string) $request->input('range');

        return isset(VendorPriceComparisonService::RANGES[$range]) ? $range : '1y';
    }

    /**
     * WH-11: ราคาทุกผู้ขายของสินค้าหนึ่งรายการ สำหรับหน้าต่างเทียบราคาในใบสั่งซื้อ
     */
    public function comparePrices(StockItem $stockItem): JsonResponse
    {
        if (!$this->canViewPrices()) {
            return response()->json(['message' => 'Permission Denied.'], 403);
        }

        $parentId = (int) parentId();
        if ((int) $stockItem->parent_id !== $parentId) {
            return response()->json(['message' => 'Not Found.'], 404);
        }

        // เรียงและสรุปตามราคาต่ำสุดเหมือนเดิม เพราะหน้าต่างเทียบราคาในใบสั่งซื้อใช้ลำดับนี้
        $vendors = collect($this->priceComparison->getComparisonSummary($parentId, $stockItem, 'all')['vendors'])
            ->sortBy('lowest_price')
            ->map(fn (array $row) => Arr::only($row, [
                'vendor_id', 'vendor_code', 'vendor_name', 'lowest_price', 'latest_price',
                'latest_price_date', 'last_order_date', 'price_record_count', 'order_count',
            ]))
            ->values()
            ->all();

        return response()->json([
            'stock_item_id' => $stockItem->id,
            'stock_item_name' => $stockItem->name,
            'lowest_price' => $vendors !== [] ? $vendors[0]['lowest_price'] : null,
            'vendors' => $vendors,
        ]);
    }
}

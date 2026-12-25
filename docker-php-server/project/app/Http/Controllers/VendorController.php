<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockItem;
use App\Models\Vendor;
use App\Models\VendorItemPrice;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class VendorController extends Controller
{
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

        return view('vendor.show', compact('vendor', 'itemPrices', 'purchaseOrders', 'canViewCost'));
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

    /**
     * WH-11: JSON endpoint aggregating vendor_item_prices + submitted PO historical prices.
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

        $grouped = [];

        // 1. Price records from vendor_item_prices
        $vendorPrices = VendorItemPrice::query()
            ->with('vendor:id,code,name,parent_id')
            ->where('parent_id', $parentId)
            ->where('stock_item_id', $stockItem->id)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->get();

        foreach ($vendorPrices as $vp) {
            if (!$vp->vendor) {
                continue;
            }
            $key = 'vendor:' . $vp->vendor_id;
            $price = (float) $vp->unit_price;
            $date = $vp->effective_date?->format('Y-m-d');

            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'vendor_id' => $vp->vendor_id,
                    'vendor_code' => $vp->vendor->code,
                    'vendor_name' => $vp->vendor->name,
                    'lowest_price' => $price,
                    'latest_price' => $price,
                    'latest_price_date' => $date,
                    'last_order_date' => null,
                    'price_record_count' => 0,
                    'order_count' => 0,
                ];
            }

            $grouped[$key]['price_record_count']++;
            if ($price < $grouped[$key]['lowest_price']) {
                $grouped[$key]['lowest_price'] = $price;
            }
            if ($date !== null && ($grouped[$key]['latest_price_date'] === null || $date > $grouped[$key]['latest_price_date'])) {
                $grouped[$key]['latest_price'] = $price;
                $grouped[$key]['latest_price_date'] = $date;
            }
        }

        // 2. Historical prices from submitted purchase_order_items
        $hasVendorIdCol = Schema::hasColumn('purchase_orders', 'vendor_id');
        $selectColumns = [
            'purchase_order_items.unit_price',
            'purchase_order_items.quantity',
            'purchase_orders.id as po_id',
            'purchase_orders.to as po_to',
            'purchase_orders.order_date',
            'purchase_orders.created_at as po_created_at',
        ];
        if ($hasVendorIdCol) {
            $selectColumns[] = 'purchase_orders.vendor_id as po_vendor_id';
        }

        $poItems = PurchaseOrderItem::query()
            ->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
            ->where('purchase_orders.parent_id', $parentId)
            ->where('purchase_orders.status', 'submitted')
            ->where('purchase_order_items.stock_item_id', $stockItem->id)
            ->orderByDesc('purchase_orders.order_date')
            ->orderByDesc('purchase_orders.id')
            ->select($selectColumns)
            ->get();

        $vendorMap = [];
        if ($hasVendorIdCol) {
            $vendorIds = $poItems->pluck('po_vendor_id')->filter()->unique()->values()->all();
            if ($vendorIds !== []) {
                $vendorMap = Vendor::where('parent_id', $parentId)
                    ->whereIn('id', $vendorIds)
                    ->get()
                    ->keyBy('id')
                    ->all();
            }
        }

        foreach ($poItems as $item) {
            $poVendorId = $hasVendorIdCol ? ($item->po_vendor_id ? (int) $item->po_vendor_id : null) : null;
            $toText = trim((string) ($item->po_to ?? ''));
            if ($poVendorId !== null && isset($vendorMap[$poVendorId])) {
                $key = 'vendor:' . $poVendorId;
                $vendorName = $vendorMap[$poVendorId]->name;
                $vendorCode = $vendorMap[$poVendorId]->code;
            } else {
                $normalizedName = $toText !== '' ? $toText : 'ไม่ระบุผู้ขาย';
                $key = 'text:' . mb_strtolower($normalizedName);
                $vendorName = $normalizedName;
                $vendorCode = null;
                $poVendorId = null;
            }

            $price = (float) $item->unit_price;
            $orderDate = $item->order_date
                ? Carbon::parse($item->order_date)->format('Y-m-d')
                : ($item->po_created_at ? Carbon::parse($item->po_created_at)->format('Y-m-d') : null);

            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'vendor_id' => $poVendorId,
                    'vendor_code' => $vendorCode,
                    'vendor_name' => $vendorName,
                    'lowest_price' => $price,
                    'latest_price' => $price,
                    'latest_price_date' => $orderDate,
                    'last_order_date' => $orderDate,
                    'price_record_count' => 0,
                    'order_count' => 0,
                ];
            }

            $grouped[$key]['order_count']++;
            if ($price < $grouped[$key]['lowest_price']) {
                $grouped[$key]['lowest_price'] = $price;
            }
            if ($orderDate !== null && ($grouped[$key]['last_order_date'] === null || $orderDate > $grouped[$key]['last_order_date'])) {
                $grouped[$key]['last_order_date'] = $orderDate;
            }
            if ($orderDate !== null && ($grouped[$key]['latest_price_date'] === null || $orderDate > $grouped[$key]['latest_price_date'])) {
                $grouped[$key]['latest_price'] = $price;
                $grouped[$key]['latest_price_date'] = $orderDate;
            }
        }

        $vendors = array_values($grouped);
        usort($vendors, static fn (array $a, array $b): int => $a['lowest_price'] <=> $b['lowest_price']);

        return response()->json([
            'stock_item_id' => $stockItem->id,
            'stock_item_name' => $stockItem->name,
            'lowest_price' => $vendors !== [] ? $vendors[0]['lowest_price'] : null,
            'vendors' => $vendors,
        ]);
    }
}

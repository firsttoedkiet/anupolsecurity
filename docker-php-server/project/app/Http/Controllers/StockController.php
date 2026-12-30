<?php

namespace App\Http\Controllers;

use App\Models\StockCategory;
use App\Models\StockItem;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        if (\Auth::user()->can('manage stock')) {
            $query = StockItem::with(['category', 'warehouse'])->where('parent_id', parentId());
            if ($request->filled('warehouse_id')) {
                $query->where('warehouse_id', $request->warehouse_id);
            }
            $conditionTotals = StockItem::conditionTotals(clone $query);
            if (array_key_exists((string) $request->item_condition, StockItem::$conditions)) {
                $query->condition($request->item_condition);
            }
            $stockItems = $query->orderBy('warehouse_id')->orderBy('category_id')->orderBy('name')->orderBy('size')->paginate(datatableListPerPage())->withQueryString();
            $warehouses = Warehouse::forDropdown();
            $canViewCost = \Auth::user()->can('view stock cost price');
            return view('stock.index', compact('stockItems', 'warehouses', 'canViewCost', 'conditionTotals'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function create()
    {
        if (\Auth::user()->can('create stock')) {
            $categories = StockCategory::forDropdown();
            $categoryShowSize = StockCategory::whereIn('id', array_keys($categories))
                ->get()
                ->pluck('show_size', 'id')
                ->toArray();
            $warehouses = Warehouse::forDropdown();
            $warehouseConditions = Warehouse::where('parent_id', parentId())->pluck('stock_condition', 'id');
            $canViewCost = \Auth::user()->can('view stock cost price');

            return view('stock.create', compact('categories', 'categoryShowSize', 'warehouses', 'warehouseConditions', 'canViewCost'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function store(Request $request)
    {
        if (\Auth::user()->can('create stock')) {
            $canViewCost = \Auth::user()->can('view stock cost price');
            $validator = \Validator::make($request->all(), [
                'name' => 'required',
                'category_id' => 'required|exists:stock_categories,id',
                'type' => 'required|in:reusable,consumable',
                'warehouse_id' => 'nullable|exists:warehouses,id',
                'quantity' => 'required|integer|min:0',
                'unit_price' => $canViewCost ? 'required|numeric|min:0' : 'nullable|numeric|min:0',
                'selling_price' => 'nullable|numeric|min:0',
                'guard_deduct_price' => 'nullable|numeric|min:0',
                'min_stock' => 'nullable|integer|min:0',
                'item_condition' => 'nullable|in:new,second_hand',
            ]);
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $pid = parentId();
            $category = StockCategory::find($request->category_id);
            $item = new StockItem();
            $item->equipment_code = StockItem::generateEquipmentCode($pid);
            $item->category_id = $request->category_id;
            $item->name = $request->name;
            $item->type = $request->type;
            $item->size = $category && $category->show_size ? $request->size : null;
            $item->warehouse_id = $request->warehouse_id;
            $item->item_condition = $this->conditionForWarehouse($request->warehouse_id, $request->input('item_condition'));
            $item->quantity = $request->quantity;
            $item->unit_price = $canViewCost ? $request->unit_price : 0;
            $item->selling_price = $request->input('selling_price', 0) ?? 0;
            $item->guard_deduct_price = $request->input('guard_deduct_price', 0) ?? 0;
            $item->min_stock = (int) ($request->input('min_stock', 0) ?? 0);
            $item->description = $request->description;
            $item->brand_model = $request->brand_model;
            $item->parent_id = $pid;
            if ($request->hasFile('image')) {
                $extension = $request->file('image')->getClientOriginalExtension();
                $name = \Str::uuid() . '.' . $extension;
                $request->file('image')->storeAs('upload/stock', $name, 'public');
                $item->image = $name;
            }
            $item->save();
            return redirect()->route('stock.index')->with('success', __('Stock item successfully created.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function show(StockItem $stock)
    {
        //
    }

    public function edit($id)
    {
        if (\Auth::user()->can('edit stock')) {
            $id = decrypt($id);
            $stockItem = StockItem::with(['category', 'warehouse'])->where('parent_id', parentId())->findOrFail($id);
            $categories = StockCategory::forDropdown();
            $categoryShowSize = StockCategory::whereIn('id', array_keys($categories))
                ->get()
                ->pluck('show_size', 'id')
                ->toArray();
            $warehouses = Warehouse::forDropdown();
            $warehouseConditions = Warehouse::where('parent_id', parentId())->pluck('stock_condition', 'id');
            $canViewCost = \Auth::user()->can('view stock cost price');

            return view('stock.edit', compact('stockItem', 'categories', 'categoryShowSize', 'warehouses', 'warehouseConditions', 'canViewCost'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit stock')) {
            $canViewCost = \Auth::user()->can('view stock cost price');
            $validator = \Validator::make($request->all(), [
                'name' => 'required',
                'category_id' => 'required|exists:stock_categories,id',
                'type' => 'required|in:reusable,consumable',
                'warehouse_id' => 'nullable|exists:warehouses,id',
                'unit_price' => $canViewCost ? 'required|numeric|min:0' : 'nullable|numeric|min:0',
                'selling_price' => 'nullable|numeric|min:0',
                'guard_deduct_price' => 'nullable|numeric|min:0',
                'min_stock' => 'nullable|integer|min:0',
                'item_condition' => 'nullable|in:new,second_hand',
            ]);
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $id = decrypt($id);
            $item = StockItem::where('parent_id', parentId())->findOrFail($id);
            $category = StockCategory::find($request->category_id);
            $item->name = $request->name;
            $item->category_id = $request->category_id;
            $item->type = $request->type;
            $item->size = $category && $category->show_size ? $request->size : null;
            // จำนวนและคลังเปลี่ยนได้ผ่านการรับ จ่าย โอน หรือตรวจนับเท่านั้น เพื่อให้มีประวัติทุกครั้ง
            if ($item->warehouse_id && (int) $item->quantity > 0 && (int) $request->warehouse_id !== (int) $item->warehouse_id) {
                return redirect()->back()->with('error', __('สินค้ายังมีของคงเหลือ กรุณาย้ายคลังด้วยการโอนสต็อก'));
            }
            $condition = $this->conditionForWarehouse($request->warehouse_id, $request->input('item_condition') ?: $item->conditionKey());
            if ($condition !== $item->conditionKey() && ((int) $item->quantity > 0 || $item->hasSecondHandCode())) {
                // สินค้าที่ปนอยู่ในคลังเดิมก่อนแยกคลัง แก้ข้อมูลอื่นได้โดยสภาพไม่เปลี่ยน
                $inFixedWarehouse = (int) $request->warehouse_id === (int) $item->warehouse_id
                    && in_array($item->warehouse?->stock_condition, ['new', 'second_hand'], true);
                if (!$inFixedWarehouse) {
                    return redirect()->back()->with('error', __('เปลี่ยนสภาพสินค้านี้จากหน้าแก้ไขไม่ได้ กรุณาใช้การโอนปรับสภาพเป็นมือสอง'));
                }
                $condition = $item->conditionKey();
            }
            $item->item_condition = $condition;
            $item->warehouse_id = $request->warehouse_id;
            if ($canViewCost) {
                $item->unit_price = $request->unit_price;
            }
            $item->selling_price = $request->input('selling_price', 0) ?? 0;
            if ($request->has('guard_deduct_price')) {
                $item->guard_deduct_price = $request->input('guard_deduct_price', 0) ?? 0;
            }
            if ($request->has('min_stock')) {
                $item->min_stock = (int) ($request->input('min_stock', 0) ?? 0);
            }
            $item->description = $request->description;
            $item->brand_model = $request->brand_model;
            if ($request->hasFile('image')) {
                $extension = $request->file('image')->getClientOriginalExtension();
                $name = \Str::uuid() . '.' . $extension;
                $request->file('image')->storeAs('upload/stock', $name, 'public');
                $item->image = $name;
            }
            $item->save();
            return redirect()->route('stock.index')->with('success', __('Stock item successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function quickStore(Request $request)
    {
        if (!\Auth::user()->can('create stock') && !\Auth::user()->can('create purchase request')) {
            return response()->json(['success' => false, 'message' => __('Permission Denied.')], 403);
        }
        $canViewCost = \Auth::user()->can('view stock cost price');
        $validator = \Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:stock_categories,id',
            'type' => 'required|in:reusable,consumable',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'unit_price' => $canViewCost ? 'required|numeric|min:0' : 'nullable|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0',
            'guard_deduct_price' => 'nullable|numeric|min:0',
            'min_stock' => 'nullable|integer|min:0',
            'brand_model' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:' . fileMaxKb('image'),
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->getMessageBag()->first()], 422);
        }
        $pid = parentId();
        $category = StockCategory::find($request->category_id);
        $item = new StockItem();
        $item->equipment_code = StockItem::generateEquipmentCode($pid);
        $item->category_id = $request->category_id;
        $item->name = $request->name;
        $item->type = $request->type;
        $item->size = $category && $category->show_size ? ($request->size ?? null) : null;
        $item->warehouse_id = $request->warehouse_id;
        $item->item_condition = $this->conditionForWarehouse($request->warehouse_id, null);
        $item->quantity = 0;
        $item->unit_price = $canViewCost ? $request->unit_price : 0;
        $item->selling_price = $request->input('selling_price', 0) ?? 0;
        $item->guard_deduct_price = $request->input('guard_deduct_price', 0) ?? 0;
        $item->min_stock = (int) ($request->input('min_stock', 0) ?? 0);
        $item->brand_model = $request->brand_model;
        $item->description = $request->description;
        $item->parent_id = $pid;
        if ($request->hasFile('image')) {
            $extension = $request->file('image')->getClientOriginalExtension();
            $name = \Str::uuid() . '.' . $extension;
            $request->file('image')->storeAs('upload/stock', $name, 'public');
            $item->image = $name;
        }
        $item->save();

        $displayName = $item->name . ($item->size ? ' (' . $item->size . ')' : '');
        $itemPayload = [
            'id' => $item->id,
            'name' => $displayName,
            'code' => $item->equipment_code,
        ];
        if ($canViewCost) {
            $itemPayload['unit_price'] = (float) $item->unit_price;
        }

        return response()->json([
            'success' => true,
            'item' => $itemPayload,
        ]);
    }

    /** คลังมือหนึ่งและมือสองกำหนดสภาพสินค้าให้เอง คลังรวมหรือยังไม่เลือกคลังใช้ค่าที่กรอก */
    private function conditionForWarehouse($warehouseId, ?string $requested): string
    {
        $condition = $warehouseId ? Warehouse::where('parent_id', parentId())->whereKey($warehouseId)->value('stock_condition') : null;

        return in_array($condition, ['new', 'second_hand'], true) ? $condition : ($requested ?: 'new');
    }

    public function destroy($id)
    {
        if (\Auth::user()->can('delete stock')) {
            $id = decrypt($id);
            $item = StockItem::where('parent_id', parentId())->findOrFail($id);

            $reason = trim((string) request('reason'));
            if ($reason === '') {
                return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
            }

            try {
                $item->void($reason, (int) \Auth::id());
            } catch (\InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            return redirect()->route('stock.index')->with('success', __('Stock item successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }
}

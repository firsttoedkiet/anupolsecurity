<?php

namespace App\Http\Controllers;

use App\Models\StockCategory;
use App\Models\StockItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockCategoryController extends Controller
{
    public function index()
    {
        if (\Auth::user()->can('manage stock category')) {
            $pid = parentId();
            $categories = StockCategory::forCompany((int) $pid)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(datatableListPerPage())
                ->withQueryString();
            return view('stock_category.index', compact('categories'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function create()
    {
        if (\Auth::user()->can('create stock category')) {
            return view('stock_category.create');
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function store(Request $request)
    {
        if (\Auth::user()->can('create stock category')) {
            $validator = \Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'equipment_scope' => 'nullable|in:personal,site,both',
            ]);
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            if (StockCategory::nameTaken($request->name, (int) parentId())) {
                return redirect()->back()->with('error', __('ชื่อหมวดหมู่นี้มีอยู่แล้ว'));
            }
            $cat = new StockCategory();
            $cat->name = trim($request->name);
            $cat->name_en = $request->name_en;
            $cat->description = $request->description;
            $cat->sort_order = $request->sort_order ?? 0;
            $cat->show_size = $request->boolean('show_size');
            $cat->equipment_scope = $request->input('equipment_scope') ?: 'personal';
            $cat->parent_id = parentId();
            $cat->save();
            return redirect()->route('stock-category.index')->with('success', __('Category successfully created.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    /** เพิ่มหมวดหมู่จากในฟอร์มสินค้าหรือใบขอซื้อโดยไม่ต้องออกจากหน้า */
    public function quickStore(Request $request): JsonResponse
    {
        if (!\Auth::user()->can('create stock category') && !\Auth::user()->can('create stock')) {
            return response()->json(['success' => false, 'message' => __('Permission Denied.')], 403);
        }
        $validator = \Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'equipment_scope' => 'nullable|in:personal,site,both',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->getMessageBag()->first()], 422);
        }
        $pid = (int) parentId();
        if (StockCategory::nameTaken($request->name, $pid)) {
            return response()->json(['success' => false, 'message' => __('ชื่อหมวดหมู่นี้มีอยู่แล้ว')], 422);
        }
        $category = StockCategory::create([
            'name' => trim($request->name),
            'sort_order' => 0,
            'show_size' => $request->boolean('show_size'),
            'equipment_scope' => $request->input('equipment_scope') ?: 'personal',
            'parent_id' => $pid,
        ]);

        return response()->json(['success' => true, 'category' => $category->only(['id', 'name', 'show_size'])]);
    }

    public function show(StockCategory $stockCategory)
    {
        //
    }

    public function edit($id)
    {
        if (\Auth::user()->can('edit stock category')) {
            $id = decrypt($id);
            $category = StockCategory::forCompany((int) parentId())->findOrFail($id);
            return view('stock_category.edit', compact('category'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit stock category')) {
            $validator = \Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'equipment_scope' => 'nullable|in:personal,site,both',
            ]);
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $id = decrypt($id);
            $cat = StockCategory::findOrFail($id);
            $canEdit = $cat->parent_id === parentId() || ($cat->parent_id === 0 && in_array(\Auth::user()->type, ['super admin', 'owner', 'manager']));
            if (!$canEdit) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
            // ชื่อซ้ำที่มีมาก่อนยังแก้ช่องอื่นได้ ตรวจเมื่อเปลี่ยนชื่อเท่านั้น
            if (trim($request->name) !== trim((string) $cat->name) && StockCategory::nameTaken($request->name, (int) parentId(), (int) $cat->id)) {
                return redirect()->back()->with('error', __('ชื่อหมวดหมู่นี้มีอยู่แล้ว'));
            }
            $cat->name = trim($request->name);
            $cat->name_en = $request->name_en;
            $cat->description = $request->description;
            $cat->sort_order = $request->sort_order ?? 0;
            $cat->show_size = $request->boolean('show_size');
            if ($request->filled('equipment_scope')) {
                $cat->equipment_scope = $request->input('equipment_scope');
            }
            $cat->save();
            return redirect()->route('stock-category.index')->with('success', __('Category successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function destroy($id)
    {
        if (\Auth::user()->can('delete stock category')) {
            $id = decrypt($id);
            $cat = StockCategory::findOrFail($id);
            if ($cat->parent_id === 0) {
                return redirect()->back()->with('error', __('Cannot delete system category.'));
            }
            if ($cat->parent_id !== parentId()) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
            if (StockItem::where('category_id', $cat->id)->exists()) {
                return redirect()->back()->with('error', __('Cannot delete. Category is in use.'));
            }
            $cat->delete();
            return redirect()->route('stock-category.index')->with('success', __('Category successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }
}

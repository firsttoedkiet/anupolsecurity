<?php

namespace App\Http\Controllers;

use App\Models\StockCategory;
use App\Models\StockItem;
use Illuminate\Http\Request;

class StockCategoryController extends Controller
{
    public function index()
    {
        if (\Auth::user()->can('manage stock category')) {
            $pid = parentId();
            $categories = StockCategory::where('parent_id', 0)
                ->orWhere('parent_id', $pid)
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
                'name' => 'required',
            ]);
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $cat = new StockCategory();
            $cat->name = $request->name;
            $cat->name_en = $request->name_en;
            $cat->description = $request->description;
            $cat->sort_order = $request->sort_order ?? 0;
            $cat->show_size = $request->boolean('show_size');
            $cat->parent_id = parentId();
            $cat->save();
            return redirect()->route('stock-category.index')->with('success', __('Category successfully created.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function show(StockCategory $stockCategory)
    {
        //
    }

    public function edit($id)
    {
        if (\Auth::user()->can('edit stock category')) {
            $id = decrypt($id);
            $category = StockCategory::findOrFail($id);
            return view('stock_category.edit', compact('category'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit stock category')) {
            $validator = \Validator::make($request->all(), [
                'name' => 'required',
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
            $cat->name = $request->name;
            $cat->name_en = $request->name_en;
            $cat->description = $request->description;
            $cat->sort_order = $request->sort_order ?? 0;
            $cat->show_size = $request->boolean('show_size');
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

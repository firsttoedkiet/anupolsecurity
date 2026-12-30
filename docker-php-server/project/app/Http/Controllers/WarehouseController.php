<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function index()
    {
        if (\Auth::user()->can('manage warehouse')) {
            $warehouses = Warehouse::where('parent_id', parentId())
                ->orderBy('name')
                ->paginate(datatableListPerPage())
                ->withQueryString();
            return view('warehouse.index', compact('warehouses'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function create()
    {
        if (\Auth::user()->can('create warehouse')) {
            return view('warehouse.create');
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function store(Request $request)
    {
        if (\Auth::user()->can('create warehouse')) {
            $validator = \Validator::make($request->all(), [
                'name' => 'required',
                'type' => 'required|in:center,client_site',
                'stock_condition' => 'nullable|in:new,second_hand,mixed',
            ]);
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $pid = parentId();
            $warehouse = new Warehouse();
            $warehouse->name = $request->name;
            $warehouse->code = $request->code ?: Warehouse::generateCode($pid);
            $warehouse->type = $request->type;
            $warehouse->stock_condition = $request->input('stock_condition') ?: 'new';
            $warehouse->address = $request->address;
            $warehouse->is_active = $request->boolean('is_active', true);
            $warehouse->parent_id = $pid;
            $warehouse->save();
            return redirect()->route('warehouse.index')->with('success', __('Warehouse successfully created.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function show(Warehouse $warehouse)
    {
        //
    }

    public function edit($id)
    {
        if (\Auth::user()->can('edit warehouse')) {
            $id = decrypt($id);
            $warehouse = Warehouse::where('parent_id', parentId())->findOrFail($id);
            return view('warehouse.edit', compact('warehouse'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit warehouse')) {
            $validator = \Validator::make($request->all(), [
                'name' => 'required',
                'type' => 'required|in:center,client_site',
                'stock_condition' => 'nullable|in:new,second_hand,mixed',
            ]);
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $id = decrypt($id);
            $warehouse = Warehouse::where('parent_id', parentId())->findOrFail($id);
            $condition = $request->input('stock_condition') ?: $warehouse->stock_condition;
            $misplaced = $condition === 'mixed' ? null : $warehouse->stockItems()
                ->where('quantity', '>', 0)
                ->where('item_condition', '!=', $condition)
                ->first();
            if ($misplaced) {
                return redirect()->back()->with('error', __('เปลี่ยนเป็น:condition ไม่ได้ ยังมีสินค้า:item (:name) คงเหลืออยู่', [
                    'condition' => __(Warehouse::$stockConditions[$condition]),
                    'item' => $misplaced->conditionLabel(),
                    'name' => $misplaced->name,
                ]));
            }
            $warehouse->stock_condition = $condition;
            $warehouse->name = $request->name;
            $warehouse->code = $request->code ?: $warehouse->code;
            $warehouse->type = $request->type;
            $warehouse->address = $request->address;
            $warehouse->is_active = $request->boolean('is_active', true);
            $warehouse->save();
            return redirect()->route('warehouse.index')->with('success', __('Warehouse successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function destroy($id)
    {
        if (\Auth::user()->can('delete warehouse')) {
            $id = decrypt($id);
            $warehouse = Warehouse::where('parent_id', parentId())->findOrFail($id);
            $warehouse->delete();
            return redirect()->route('warehouse.index')->with('success', __('Warehouse successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\GuardType;
use Illuminate\Http\Request;

class GuardTypeController extends Controller
{

    public function index()
    {
        if (\Auth::user()->can('manage guard type')) {
            $guardTypes = GuardType::where('parent_id', parentId())->orderBy('id', 'desc')->paginate(datatableListPerPage())->withQueryString();
            return view('guard_type.index', compact('guardTypes'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function create()
    {
        return view('guard_type.create');
    }


    public function store(Request $request)
    {
        if (\Auth::user()->can('create guard')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'name' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $guardType = new GuardType();
            $guardType->name = $request->name;
            $guardType->parent_id = parentId();
            $guardType->save();
            return redirect()->route('guard-type.index')->with('success', __('Guard type successfully created.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function show(GuardType $guardType)
    {
        //
    }


    public function edit($id)
    {
        $id = decrypt($id);
        $guardType = GuardType::findOrFail($id);
        return view('guard_type.edit', compact('guardType'));
    }


    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit guard')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'name' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $id = decrypt($id);
            $guardType = GuardType::findOrFail($id);
            $guardType->name = $request->name;
            $guardType->save();
            return redirect()->route('guard-type.index')->with('success', __('Guard type successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function destroy($id)
    {
        if (\Auth::user()->can('delete guard type')) {
            $id = decrypt($id);
            $guardType = GuardType::findOrFail($id);
            $guardType->delete();
            return redirect()->route('guard-type.index')->with('success', __('Guard type successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }
}

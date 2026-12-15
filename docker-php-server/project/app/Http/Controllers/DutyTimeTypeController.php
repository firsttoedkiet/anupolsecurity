<?php

namespace App\Http\Controllers;

use App\Models\DutyTime;
use App\Models\DutyTimeType;
use Illuminate\Http\Request;

class DutyTimeTypeController extends Controller
{

    public function index()
    {
        if (\Auth::user()->can('manage duty type')) {
            $DutyTimeTypes = DutyTimeType::where('parent_id', parentId())->orderBy('id', 'desc')->paginate(datatableListPerPage())->withQueryString();
            return view('duty_type.index', compact('DutyTimeTypes'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function create()
    {
        return view('duty_type.create');
    }


    public function store(Request $request)
    {
        if (\Auth::user()->can('create duty type')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'type' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $DutyTimeType = new DutyTimeType();
            $DutyTimeType->type = $request->type;
            $DutyTimeType->parent_id = parentId();
            $DutyTimeType->save();
            return redirect()->route('duty-type.index')->with('success', __('Duty type successfully created.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function show(DutyTimeType $DutyTimeType)
    {
        //
    }


    public function edit($id)
    {
        $id = decrypt($id);

        $DutyTimeType = DutyTimeType::find($id);
        return view('duty_type.edit', compact('DutyTimeType'));
    }


    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit duty type')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'type' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $id = decrypt($id);

            $DutyTimeType = DutyTimeType::find($id);
            $DutyTimeType->type = $request->type;
            $DutyTimeType->save();
            return redirect()->route('duty-type.index')->with('success', __('Duty type successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function destroy($id)
    {
        if (\Auth::user()->can('delete duty type')) {
            $id = decrypt($id);

            $duty = DutyTimeType::find($id);
            $duty->delete();
            return redirect()->route('duty-type.index')->with('success', __('Duty type successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }
}

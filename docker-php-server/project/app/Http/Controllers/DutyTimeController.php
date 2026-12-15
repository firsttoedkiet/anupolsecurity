<?php

namespace App\Http\Controllers;

use App\Models\DutyTime;
use App\Models\DutyTimeType;
use App\Models\DutyWorkingTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Spatie\Permission\Models\Role;

class DutyTimeController extends Controller
{

    public function index()
    {
        if (\Auth::user()->can('manage duty time')) {
            $dutyTimes = DutyTime::where('parent_id', parentId())->orderBy('id', 'desc')->paginate(datatableListPerPage())->withQueryString();
            return view('duty_time.index', compact('dutyTimes'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function create()
    {
        if (\Auth::user()->can('create duty time')) {
            $duty_type = DutyTimeType::where('parent_id', parentId())->get()->pluck('type', 'id');
            $duty_type->prepend(__('Select Duty Type'), '');
            $day = DutyTime::$days;
            return view('duty_time.create', compact('duty_type', 'day'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function store(Request $request)
    {
        if (\Auth::user()->can('create duty time')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'title' => 'required',
                    'company' => 'required',
                    'average_hour_per_day' => 'required',
                    'duty_type.*' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $dutyTime = new DutyTime();
            $dutyTime->title = $request->title;
            $dutyTime->company = $request->company;
            $dutyTime->average_hour_per_day = $request->average_hour_per_day;
            $dutyTime->notes = $request->notes;
            $dutyTime->parent_id = parentId();
            $dutyTime->save();
            if ($dutyTime) {
                foreach ($request->duty_type as $key => $value) {
                    $workingTime = new DutyWorkingTime();
                    $workingTime->parent_id = parentId();
                    $workingTime->duty_time_id = $dutyTime->id;
                    $workingTime->duty_type = $request->duty_type[$key];
                    $workingTime->day = $request->day[$key];
                    $workingTime->from_time = $request->from_time[$key];
                    $workingTime->to_time = $request->to_time[$key];
                    $workingTime->save();
                }
            }
            return redirect()->route('duty-time.index')->with('success', __('Duty time successfully created.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function show($ids)
    {
        if (\Auth::user()->can('create duty time')) {
            $id = Crypt::decrypt($ids);
            $dutyTime = DutyTime::find($id);
            return view('duty_time.show', compact('dutyTime'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function edit($id)
    {
        if (\Auth::user()->can('create duty time')) {
            $id = decrypt($id);
            $dutyTime = DutyTime::findOrFail($id);
            $duty_type = DutyTimeType::where('parent_id', parentId())->get()->pluck('type', 'id');
            $duty_type->prepend(__('Select Duty Type'), '');
            $day = DutyTime::$days;
            return view('duty_time.edit', compact('duty_type', 'day', 'dutyTime'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit duty time')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'title' => 'required',
                    'company' => 'required',
                    'average_hour_per_day' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $ids = [];
            $id = decrypt($id);
            $dutyTime = DutyTime::findOrFail($id);
            foreach ($dutyTime->workingTime as $key => $value) {
                $ids[$value->id] = $value->id;
            }
            $dutyTime->title = $request->title;
            $dutyTime->company = $request->company;
            $dutyTime->average_hour_per_day = $request->average_hour_per_day;
            $dutyTime->notes = $request->notes;
            $dutyTime->parent_id = parentId();
            $dutyTime->save();
            if ($dutyTime) {
                foreach ($request->duty_type as $key => $value) {
                    if (isset($request->id[$key]) && in_array($request->id[$key], $ids)) {
                        $workingTime =  DutyWorkingTime::find($request->id[$key]);
                        $workingTime->duty_type = $request->duty_type[$key];
                        $workingTime->day = $request->day[$key];
                        $workingTime->from_time = $request->from_time[$key];
                        $workingTime->to_time = $request->to_time[$key];
                        $workingTime->save();
                        unset($ids[$request->id[$key]]);
                    } else {
                        $workingTime = new DutyWorkingTime();
                        $workingTime->parent_id = parentId();
                        $workingTime->duty_time_id = $dutyTime->id;
                        $workingTime->duty_type = $request->duty_type[$key];
                        $workingTime->day = $request->day[$key];
                        $workingTime->from_time = $request->from_time[$key];
                        $workingTime->to_time = $request->to_time[$key];
                        $workingTime->save();
                    }
                }
                if (count($ids) > 0) {
                    foreach ($ids as $key => $id) {
                        if ($id) {
                            $workingTime = DutyWorkingTime::find($id);
                            if ($workingTime) {
                                $workingTime->delete();
                            }
                        }
                    }
                }
            }

            return redirect()->route('duty-time.index')->with('success', __('Duty time successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function destroy($id)
    {
        if (\Auth::user()->can('create duty time')) {
            $id = decrypt($id);
            $dutyTime = DutyTime::findOrFail($id);
            if (count($dutyTime->workingTime) > 0) {
                foreach ($dutyTime->workingTime as $key => $value) {
                    $value->delete();
                }
            }
            $dutyTime->delete();
            return redirect()->route('duty-time.index')->with('success', 'Duty time successfully deleted.');
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }
}

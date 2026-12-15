<?php

namespace App\Http\Controllers;

use App\Models\complainant;
use App\Models\ComplainantattAchment;
use App\Services\ComplainantService;
use Illuminate\Http\Request;

class complainantController extends Controller
{
    public function __construct(
        protected ComplainantService $complainantService,
    ) {
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (\Auth::user()->can('manage complainant')) {
            $complainants_query = complainant::where('parent_id', parentId());
            $this->complainantService->applyListVisibilityScope($complainants_query, auth()->user());
            $complainants = $complainants_query->orderBy('id', 'desc')->paginate(datatableListPerPage())->withQueryString();
            return view('complainant.index', compact('complainants'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (\Auth::user()->can('create complainant')) {
            $users = $this->complainantService->usersForSelect(parentId());
            return view('complainant.create', compact('users'));
        } else {
            $return['status'] = 'error';
            $return['messages'] = __('Permission denied.');
            return response()->json($return);
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        if (\Auth::user()->can('create complainant')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'title' => 'required',
                    'against_id' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first());
            }

            $parentId = parentId();
            $reportedById = (int) auth()->id();
            try {
                $this->complainantService->assertSelectableUser($parentId, $reportedById, 'reported_by_id');
                $this->complainantService->assertSelectableUser($parentId, (int) $request->against_id, 'against_id');
            } catch (\Illuminate\Validation\ValidationException $e) {
                return redirect()->back()->with('error', $e->validator->errors()->first());
            }

            $complainant = new complainant();
            $complainant->reported_by_id = $reportedById;
            $complainant->against_id = $request->against_id;
            $complainant->title = $request->title;
            $complainant->description = $request->description;
            $complainant->priority = $request->priority;
            $complainant->status = $request->status;
            $complainant->parent_id = parentId();
            $complainant->save();

            if ($request->hasFile('attachment')) {
                foreach ($request->attachment as $key => $value) {
                    $image = $value;
                    $imageFilenameWithExt = $image->getClientOriginalName();
                    $imageFilename = pathinfo($imageFilenameWithExt, PATHINFO_FILENAME);
                    $imageExtension = $image->getClientOriginalExtension();
                    $imageFileName = $imageFilename . '_' . time() . '.' . $imageExtension;
                    
                    $image->storeAs('upload/complainant', $imageFileName, 'public');

                    $ComplainantattAchment = new ComplainantattAchment();
                    $ComplainantattAchment->complaint_id = $complainant->id;
                    $ComplainantattAchment->file = 'upload/complainant/' . $imageFileName;
                    $ComplainantattAchment->save();
                }
            }

            return redirect()->back()->with('success', __('complainant successfully created.'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\complainant  $complainant
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        if (\Auth::user()->can('show complainant')) {
            $id = decrypt($id);

            $item = complainant::find($id);
            if ($item) {
                return view('complainant.show', compact('item'));
            } else {
                $return['status'] = 'error';
                $return['messages'] = __('complainant not found.');
                return response()->json($return);
            }
        } else {
            $return['status'] = 'error';
            $return['messages'] = __('Permission denied.');
            return response()->json($return);
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\complainant  $complainant
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        if (\Auth::user()->can('edit complainant')) {
            $id = decrypt($id);

            $complainant = complainant::find($id);
            if ($complainant) {
                $users = $this->complainantService->usersForSelect(parentId());
                return view('complainant.edit', compact('complainant', 'users'));
            } else {
                $return['status'] = 'error';
                $return['messages'] = __('complainant not found.');
                return response()->json($return);
            }
        } else {
            $return['status'] = 'error';
            $return['messages'] = __('Permission denied.');
            return response()->json($return);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\complainant  $complainant
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit complainant')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'title' => 'required',
                    'against_id' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first());
            }

            $parentId = parentId();
            try {
                $this->complainantService->assertSelectableUser($parentId, (int) $request->against_id, 'against_id');
            } catch (\Illuminate\Validation\ValidationException $e) {
                return redirect()->back()->with('error', $e->validator->errors()->first());
            }

            $id = decrypt($id);
            $complainant = complainant::find($id);
            $complainant->against_id = $request->against_id;
            $complainant->title = $request->title;
            $complainant->description = $request->description;
            $complainant->priority = $request->priority;
            $complainant->status = $request->status;
            $complainant->parent_id = parentId();
            $complainant->save();

            if ($request->hasFile('attachment')) {
                foreach ($request->attachment as $key => $value) {
                    $image = $value;
                    $imageFilenameWithExt = $image->getClientOriginalName();
                    $imageFilename = pathinfo($imageFilenameWithExt, PATHINFO_FILENAME);
                    $imageExtension = $image->getClientOriginalExtension();
                    $imageFileName = $imageFilename . '_' . time() . '.' . $imageExtension;
                    
                    $image->storeAs('upload/complainant', $imageFileName, 'public');

                    $ComplainantattAchment = new ComplainantattAchment();
                    $ComplainantattAchment->complaint_id = $complainant->id;
                    $ComplainantattAchment->file = 'upload/complainant/' . $imageFileName;
                    $ComplainantattAchment->save();
                }
            }

            return redirect()->back()->with('success', __('complainant successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\complainant  $complainant
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        if (\Auth::user()->can('delete complainant')) {
            $id = decrypt($id);

            ComplainantattAchment::where('complaint_id', $id)->delete();
            $complainant = complainant::find($id);
            if ($complainant) {
                $complainant->delete();
                return redirect()->back()->with('success', 'complainant successfully deleted.');
            } else {
                return redirect()->back()->with('error', 'complainant not found.');
            }
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }
}

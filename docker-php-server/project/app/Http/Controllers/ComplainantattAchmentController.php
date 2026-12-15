<?php

namespace App\Http\Controllers;

use App\Models\ComplainantattAchment;
use Illuminate\Http\Request;

class ComplainantattAchmentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        if (\Auth::user()->can('create complainant attachment')) {
            $complainant_id = $request->complainant_id;
            return view('complainant.createattachment', compact('complainant_id'));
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
        if (\Auth::user()->can('create complainant attachment')) {
            $complainant_id = $request->complainant_id;
            if ($request->hasFile('attachment')) {
                foreach ($request->attachment as $key => $value) {
                    $image = $value;
                    $imageFilenameWithExt = $image->getClientOriginalName();
                    $imageFilename = pathinfo($imageFilenameWithExt, PATHINFO_FILENAME);
                    $imageExtension = $image->getClientOriginalExtension();
                    $imageFileName = $imageFilename . '_' . time() . '.' . $imageExtension;
                    
                    $image->storeAs('upload/complainant', $imageFileName, 'public');

                    $ComplainantattAchment = new ComplainantattAchment();
                    $ComplainantattAchment->complaint_id = $complainant_id;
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
     * @param  \App\Models\ComplainantattAchment  $complainantattAchment
     * @return \Illuminate\Http\Response
     */
    public function show(ComplainantattAchment $complainantattAchment)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\ComplainantattAchment  $complainantattAchment
     * @return \Illuminate\Http\Response
     */
    public function edit(ComplainantattAchment $complainantattAchment)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\ComplainantattAchment  $complainantattAchment
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, ComplainantattAchment $complainantattAchment)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\ComplainantattAchment  $complainantattAchment
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        if (\Auth::user()->can('delete complainant attachment')) {
            $id = decrypt($id);
            $ComplainantattAchment = ComplainantattAchment::find($id);
            $path = 'public/upload/complainant/';
            $imgName = ltrim(str_replace('upload/complainant', '', $ComplainantattAchment->file), '/');
            \Storage::delete($path.$imgName);
            if ($ComplainantattAchment) {
                $ComplainantattAchment->delete();
                return redirect()->back()->with('success', __('Attachment successfully deleted.'));
            } else {
                return redirect()->back()->with('error', __('Attachment not found.'));
            }
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }
}

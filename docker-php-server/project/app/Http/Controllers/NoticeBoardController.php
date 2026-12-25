<?php

namespace App\Http\Controllers;

use App\Models\NoticeBoard;
use Illuminate\Http\Request;

class NoticeBoardController extends Controller
{

    public function index()
    {
        if (\Auth::user()->can('manage note')) {
            $notes = NoticeBoard::where('parent_id', parentId())->orderBy('id', 'desc')->get();
            return view('note.index', compact('notes'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }

    public function create()
    {
        return view('note.create');
    }

    public function store(Request $request)
    {
        if (\Auth::user()->can('create note')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'title' => 'required',
                    'type' => 'required|in:urgent,announcement',
                    'description' => 'required',
                    'thumbnail' => 'nullable|image|max:' . fileMaxKb('upload'),
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }

            $noteFileName = '';
            if (!empty($request->attachment)) {
                $noteFilenameWithExt = $request->file('attachment')->getClientOriginalName();
                $noteFilename = pathinfo($noteFilenameWithExt, PATHINFO_FILENAME);
                $noteExtension = $request->file('attachment')->getClientOriginalExtension();
                $noteFileName = $noteFilename . '_' . time() . '.' . $noteExtension;
                $request->file('attachment')->storeAs('upload/applicant/attachment', $noteFileName, 'public');
            }

            $thumbnailFileName = '';
            if (!empty($request->thumbnail)) {
                $thumbExt = $request->file('thumbnail')->getClientOriginalExtension();
                $thumbnailFileName = 'thumb_' . time() . '.' . $thumbExt;
                $request->file('thumbnail')->storeAs('upload/applicant/thumbnail', $thumbnailFileName, 'public');
            }

            $note = new NoticeBoard();
            $note->title = $request->title;
            $note->type = $request->type;
            $note->description = $request->description;
            $note->attachment = $noteFileName;
            $note->thumbnail = $thumbnailFileName;
            $note->parent_id = \Auth::user()->id;
            $note->save();

            return redirect()->back()->with('success', __('Note successfully created.'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }


    public function show(NoticeBoard $noticeBoard)
    {
        //
    }


    public function edit($id)
    {
        if (\Auth::user()->can('edit note')) {
            $id = decrypt($id);

            $note = NoticeBoard::find($id);
            return view('note.edit', compact('note'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }


    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit note')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'title' => 'required',
                    'type' => 'required|in:urgent,announcement',
                    'description' => 'required',
                    'thumbnail' => 'nullable|image|max:' . fileMaxKb('upload'),
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $id = decrypt($id);

            $note = NoticeBoard::find($id);
            if (!empty($request->attachment)) {
                $noteFilenameWithExt = $request->file('attachment')->getClientOriginalName();
                $noteFilename = pathinfo($noteFilenameWithExt, PATHINFO_FILENAME);
                $noteExtension = $request->file('attachment')->getClientOriginalExtension();
                $noteFileName = $noteFilename . '_' . time() . '.' . $noteExtension;
                if (!empty($note->attachment)) {
                    \Storage::delete('public/upload/applicant/attachment/' . $note->attachment);
                }
                $request->file('attachment')->storeAs('upload/applicant/attachment', $noteFileName, 'public');
                $note->attachment = $noteFileName;
            }

            if (!empty($request->thumbnail)) {
                $thumbExt = $request->file('thumbnail')->getClientOriginalExtension();
                $thumbnailFileName = 'thumb_' . time() . '.' . $thumbExt;
                if (!empty($note->thumbnail)) {
                    \Storage::delete('public/upload/applicant/thumbnail/' . $note->thumbnail);
                }
                $request->file('thumbnail')->storeAs('upload/applicant/thumbnail', $thumbnailFileName, 'public');
                $note->thumbnail = $thumbnailFileName;
            }

            $note->title = $request->title;
            $note->type = $request->type;
            $note->description = $request->description;
            $note->save();

            return redirect()->back()->with('success', __('Note successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }


    public function destroy($id)
    {
        if (\Auth::user()->can('delete note')) {
            $id = decrypt($id);

            $note = NoticeBoard::find($id);
            
            if ($note->attachment) {
                \Storage::delete('public/upload/applicant/attachment/' . $note->attachment);
            }
            if ($note->thumbnail) {
                \Storage::delete('public/upload/applicant/thumbnail/' . $note->thumbnail);
            }
            $note->delete();

            return redirect()->back()->with('success', 'Note successfully deleted.');
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }
}

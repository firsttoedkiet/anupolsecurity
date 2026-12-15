<?php

namespace App\Http\Controllers;

use App\Models\JobDescription;
use App\Services\JobDescriptionAutoSignedPdfService;
use App\Services\JobDescriptionSignatureImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class JobDescriptionController extends Controller
{
    public function index(Request $request)
    {
        if (\Auth::user()->can('manage job description')) {
            $pid = parentId();
            $query = JobDescription::where('parent_id', $pid)->orderBy('updated_at', 'desc');
            $jobDescriptions = $query->paginate(20);

            return view('job-description.index', compact('jobDescriptions'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function create()
    {
        if (\Auth::user()->can('create job description')) {
            return view('job-description.create');
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function store(
        Request $request,
        JobDescriptionSignatureImageService $signatureImageService,
        JobDescriptionAutoSignedPdfService $autoSignedPdfService
    ) {
        if (\Auth::user()->can('create job description')) {
            $validator = \Validator::make($request->all(), array_merge([
                'position' => 'required|string|max:500',
                'superior' => 'nullable|string|max:255',
                'subordinates' => 'nullable|string|max:500',
                'responsibilities' => 'nullable|array',
                'responsibilities.*' => 'nullable|string|max:2000',
                'qualifications' => 'nullable|array',
                'qualifications.*' => 'nullable|string|max:1000',
                'essential_abilities' => 'nullable|array',
                'essential_abilities.*' => 'nullable|string|max:1000',
                'prepared_by_name' => 'nullable|string|max:255',
                'reviewed_by_name' => 'nullable|string|max:255',
                'approved_by_name' => 'nullable|string|max:255',
                'acknowledged_by_name' => 'nullable|string|max:255',
            ], self::inlineSignatureRules()));
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
            }

            $data = $request->only([
                'position', 'superior', 'subordinates',
                'prepared_by_name', 'reviewed_by_name', 'approved_by_name', 'acknowledged_by_name',
            ]);
            $data['responsibilities'] = array_values(array_filter($request->input('responsibilities', [])));
            $data['qualifications'] = array_values(array_filter($request->input('qualifications', [])));
            $data['essential_abilities'] = array_values(array_filter($request->input('essential_abilities', [])));
            $data['parent_id'] = parentId();

            $jobDescription = DB::transaction(function () use ($data, $request, $signatureImageService) {
                $jobDescription = JobDescription::create($data);
                $signatureImageService->syncInlineSignatures($jobDescription, $request);

                return $jobDescription;
            });

            $autoPdfAttached = false;
            try {
                $autoPdfAttached = $autoSignedPdfService->generateAndAttachSignedSnapshot(
                    $jobDescription->fresh(),
                    parentId(),
                    auth()->id()
                );
            } catch (\Throwable $e) {
                Log::error('job-description auto signed pdf failed', [
                    'job_description_id' => $jobDescription->id,
                    'message' => $e->getMessage(),
                ]);
            }

            return redirect()->route('job-description.index')->with(
                'success',
                $autoPdfAttached
                    ? __('สร้างใบกำหนดหน้าที่งานเรียบร้อย และสร้างไฟล์แนบอัตโนมัติจากเอกสารแล้ว')
                    : __('สร้างใบกำหนดหน้าที่งานเรียบร้อย')
            );
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function show(JobDescription $jobDescription)
    {
        if (\Auth::user()->can('manage job description') && $jobDescription->parent_id == parentId()) {
            return view('job-description.show', compact('jobDescription'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function edit(JobDescription $jobDescription)
    {
        if (\Auth::user()->can('edit job description') && $jobDescription->parent_id == parentId()) {
            return view('job-description.edit', compact('jobDescription'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function update(
        Request $request,
        JobDescription $jobDescription,
        JobDescriptionSignatureImageService $signatureImageService,
        JobDescriptionAutoSignedPdfService $autoSignedPdfService
    ) {
        if (\Auth::user()->can('edit job description') && $jobDescription->parent_id == parentId()) {
            $validator = \Validator::make($request->all(), array_merge([
                'position' => 'required|string|max:500',
                'superior' => 'nullable|string|max:255',
                'subordinates' => 'nullable|string|max:500',
                'responsibilities' => 'nullable|array',
                'responsibilities.*' => 'nullable|string|max:2000',
                'qualifications' => 'nullable|array',
                'qualifications.*' => 'nullable|string|max:1000',
                'essential_abilities' => 'nullable|array',
                'essential_abilities.*' => 'nullable|string|max:1000',
                'prepared_by_name' => 'nullable|string|max:255',
                'reviewed_by_name' => 'nullable|string|max:255',
                'approved_by_name' => 'nullable|string|max:255',
                'acknowledged_by_name' => 'nullable|string|max:255',
            ], self::inlineSignatureRules()));
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
            }

            $data = $request->only([
                'position', 'superior', 'subordinates',
                'prepared_by_name', 'reviewed_by_name', 'approved_by_name', 'acknowledged_by_name',
            ]);
            $data['responsibilities'] = array_values(array_filter($request->input('responsibilities', [])));
            $data['qualifications'] = array_values(array_filter($request->input('qualifications', [])));
            $data['essential_abilities'] = array_values(array_filter($request->input('essential_abilities', [])));

            DB::transaction(function () use ($jobDescription, $data, $request, $signatureImageService) {
                $jobDescription->update($data);
                $signatureImageService->syncInlineSignatures($jobDescription, $request);
            });

            $autoPdfAttached = false;
            try {
                $autoPdfAttached = $autoSignedPdfService->generateAndAttachSignedSnapshot(
                    $jobDescription->fresh(),
                    parentId(),
                    auth()->id()
                );
            } catch (\Throwable $e) {
                Log::error('job-description auto signed pdf failed', [
                    'job_description_id' => $jobDescription->id,
                    'message' => $e->getMessage(),
                ]);
            }

            return redirect()->route('job-description.index')->with(
                'success',
                $autoPdfAttached
                    ? __('แก้ไขใบกำหนดหน้าที่งานเรียบร้อย และสร้างไฟล์แนบอัตโนมัติจากเอกสารแล้ว')
                    : __('แก้ไขใบกำหนดหน้าที่งานเรียบร้อย')
            );
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function destroy(JobDescription $jobDescription)
    {
        if (\Auth::user()->can('delete job description') && $jobDescription->parent_id == parentId()) {
            $jobDescription->delete();
            return redirect()->route('job-description.index')->with('success', __('ลบใบกำหนดหน้าที่งานเรียบร้อย'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function print(JobDescription $jobDescription)
    {
        if (\Auth::user()->can('manage job description') && $jobDescription->parent_id == parentId()) {
            return view('job-description.print', compact('jobDescription'));
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    /**
     * @return array<string, string>
     */
    private static function inlineSignatureRules(): array
    {
        return [
            'signature_prepared' => 'nullable|string|max:750000',
            'signature_reviewed' => 'nullable|string|max:750000',
            'signature_approved' => 'nullable|string|max:750000',
            'signature_acknowledged' => 'nullable|string|max:750000',
            'signature_clear_prepared' => 'nullable|in:0,1',
            'signature_clear_reviewed' => 'nullable|in:0,1',
            'signature_clear_approved' => 'nullable|in:0,1',
            'signature_clear_acknowledged' => 'nullable|in:0,1',
        ];
    }
}

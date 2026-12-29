<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\Notification;
use App\Services\JobApplicationGuardProvisioningService;
use App\Services\JobApplicationNewApplicationLineRecipientService;
use App\Services\JobApplicationSignatureImageService;
use App\Services\LineMessagingService;
use App\Services\LineMessageTemplateService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class JobApplicationController extends Controller
{
    public function __construct(
        protected LineMessagingService $lineMessagingService,
        protected LineMessageTemplateService $lineMessageTemplateService,
        protected JobApplicationSignatureImageService $jobApplicationSignatureImageService,
        protected JobApplicationNewApplicationLineRecipientService $jobApplicationNewApplicationLineRecipientService
    ) {
    }

    public function index(Request $request)
    {
        if (\Auth::user()->can('manage job application')) {
            $validated = $request->validate([
                'q' => ['nullable', 'string', 'max:255'],
                'position' => ['nullable', 'string', 'max:100'],
                'status' => ['nullable', 'string', 'max:50'],
                'date_from' => ['nullable', 'date'],
                'date_to' => ['nullable', 'date'],
            ]);

            $query = JobApplication::where('parent_id', parentId())
                ->select([
                    'id',
                    'application_number',
                    'applicant_name',
                    'email',
                    'phone_number',
                    'position',
                    'application_date',
                    'status',
                ]);

            $q = trim((string) ($validated['q'] ?? ''));
            if ($q !== '') {
                $like = '%'.$q.'%';
                $digits = preg_replace('/\D+/', '', $q);
                $query->where(function ($w) use ($like, $digits) {
                    $w->where('application_number', 'like', $like)
                        ->orWhere('applicant_name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone_number', 'like', $like)
                        ->orWhere('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like);
                    if ($digits !== '') {
                        $w->orWhere('phone_number', 'like', '%'.$digits.'%');
                    }
                });
            }

            if (! empty($validated['position'])) {
                $query->where('position', $validated['position']);
            }

            if (! empty($validated['status'])) {
                $query->where('status', $validated['status']);
            }

            if (! empty($validated['date_from'])) {
                $query->whereDate('application_date', '>=', $validated['date_from']);
            }

            if (! empty($validated['date_to'])) {
                $query->whereDate('application_date', '<=', $validated['date_to']);
            }

            $applications = $query->orderBy('id', 'desc')
                ->paginate(datatableListPerPage())
                ->withQueryString();

            $guardTypes = \App\Models\GuardType::where('parent_id', parentId())->pluck('name', 'id');
            $statusOptions = JobApplication::getStatusOptions();

            return view('job_application.index', compact('applications', 'guardTypes', 'statusOptions'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function create()
    {
        if (\Auth::user()->can('create job application')) {
            $applicationNumber = $this->generateApplicationNumber();
            $status = JobApplication::getStatusOptions();
            $gender = JobApplication::getGenderOptions();
            $educationLevel = JobApplication::getEducationLevelOptions();
            $maritalStatus = JobApplication::getMaritalStatusOptions();
            $militaryStatus = JobApplication::getMilitaryStatusOptions();
            $vehicleType = JobApplication::getVehicleTypeOptions();
            $drivingLicenseType = JobApplication::getDrivingLicenseTypeOptions();
            $chronicDisease = JobApplication::getChronicDiseaseOptions();
            $drugUse = JobApplication::getDrugUseOptions();
            $alcoholConsumption = JobApplication::getAlcoholConsumptionOptions();
            $smoking = JobApplication::getSmokingOptions();
            $criminalRecord = JobApplication::getCriminalRecordOptions();
            $socialSecurity = JobApplication::getSocialSecurityOptions();
            $socialSecurityPreference = JobApplication::getSocialSecurityPreferenceOptions();
            $applicationChannel = JobApplication::getApplicationChannelOptions();
            $spouseTitle = JobApplication::getSpouseTitleOptions();

            // Get Guard Types
            $guardTypes = \App\Models\GuardType::where('parent_id', parentId())->get()->pluck('name', 'id');

            return view('job_application.create', compact(
                'applicationNumber',
                'status',
                'gender',
                'educationLevel',
                'maritalStatus',
                'militaryStatus',
                'vehicleType',
                'drivingLicenseType',
                'chronicDisease',
                'drugUse',
                'alcoholConsumption',
                'smoking',
                'criminalRecord',
                'socialSecurity',
                'socialSecurityPreference',
                'applicationChannel',
                'spouseTitle',
                'guardTypes'
            ));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function store(Request $request)
    {
        if (\Auth::user()->can('create job application')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'first_name' => 'required',
                    'last_name' => 'required',
                    'email' => [
                        'required',
                        'email',
                        Rule::unique('job_applications', 'email')->where('parent_id', parentId()),
                    ],
                    'phone_number' => 'required',
                    'position' => 'required',
                    'application_date' => 'required|date',
                ]
            );

            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first())->withInput();
            }

            $data = $request->except(['parent_id', 'approved_by', 'approved_at', 'rejected_by', 'rejected_at', 'screening_log']);
            $data['application_number'] = $this->generateApplicationNumber();
            $data['parent_id'] = parentId();
            $data['status'] = 'pending';

            // Sanitize phone numbers (remove non-numeric characters)
            $phoneFields = ['phone_number', 'registered_phone', 'father_phone', 'mother_phone', 'spouse_phone', 'emergency_contact_phone'];
            foreach ($phoneFields as $field) {
                if (isset($data[$field])) {
                    $data[$field] = preg_replace('/\D/', '', $data[$field]);
                }
            }

            // Create applicant_name from first_name + last_name
            if (empty($data['applicant_name']) && !empty($data['first_name']) && !empty($data['last_name'])) {
                $data['applicant_name'] = trim($data['first_name'] . ' ' . $data['last_name']);
            }

            // Handle work_experiences JSON
            if ($request->has('work_experiences') && is_array($request->work_experiences)) {
                // Filter out empty entries and encode with JSON_UNESCAPED_UNICODE to preserve Thai characters
                $filteredExperiences = array_filter($request->work_experiences, function ($exp) {
                    return !empty($exp['company_name']) || !empty($exp['position']) || !empty($exp['duration']);
                });
                $data['work_experiences'] = !empty($filteredExperiences) ? json_encode(array_values($filteredExperiences), JSON_UNESCAPED_UNICODE) : null;
            }

            // Handle file uploads
            if ($request->hasFile('photo')) {
                $data['photo'] = $request->file('photo')->store('job_applications/photos', 'public');
            }

            // Handle other_documents file uploads
            if ($request->hasFile('other_documents')) {
                $otherDocuments = [];
                foreach ($request->file('other_documents') as $file) {
                    $originalName = $file->getClientOriginalName();
                    $extension = $file->getClientOriginalExtension();
                    $newName = 'JobApp-' . time() . '-' . uniqid() . '.' . $extension;

                    // Store with new name but keep original name for display
                    $path = $file->storeAs('job_applications/other_documents', $newName, 'public');

                    $otherDocuments[] = [
                        'name' => $originalName,
                        'path' => $path
                    ];
                }
                $data['other_documents'] = $otherDocuments;
            }

            $application = JobApplication::create($data);

            // Send LINE ไปยังผู้มีสิทธิ์ manage job application (รวม owner / manager / hr ตามที่มอบสิทธิ์) ที่ผูก LINE แล้ว
            try {
                $applicationParentId = (int) $application->parent_id;
                $targetUsers = $this->jobApplicationNewApplicationLineRecipientService
                    ->usersForNewApplicationNotification($applicationParentId);



                $lineUserIds = $targetUsers->pluck('line_user_id')->toArray();

                if (!empty($lineUserIds)) {
                    $message = $this->lineMessageTemplateService->getNewJobApplicationMessage($application);
                    $this->lineMessagingService->multicast($lineUserIds, $message, null, 'job_application');
                } else {
                    \Log::warning('No users found with Line account connected.');
                }
            } catch (\Exception $e) {
                // Log error but don't fail the request
                \Log::error('Line Notification Error: ' . $e->getMessage());
                \Log::error($e->getTraceAsString());
            }

            return redirect()->route('job-application.index')->with('success', __('Job application created successfully.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function show($id)
    {
        if (\Auth::user()->can('show job application')) {
            $application = JobApplication::where('parent_id', parentId())->findOrFail($id);

            // work_experiences is automatically cast to array by the model
            if (empty($application->work_experiences)) {
                $application->work_experiences = [];
            }

            $guardTypes = \App\Models\GuardType::where('parent_id', parentId())->pluck('name', 'id');

            return view('job_application.show', compact('application', 'guardTypes'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function edit($id)
    {
        if (\Auth::user()->can('edit job application')) {
            $application = JobApplication::where('parent_id', parentId())->findOrFail($id);

            // work_experiences is automatically cast to array by the model
            if (empty($application->work_experiences)) {
                $application->work_experiences = [];
            }

            $gender = JobApplication::getGenderOptions();
            $educationLevel = JobApplication::getEducationLevelOptions();
            $maritalStatus = JobApplication::getMaritalStatusOptions();
            $militaryStatus = JobApplication::getMilitaryStatusOptions();
            $vehicleType = JobApplication::getVehicleTypeOptions();
            $drivingLicenseType = JobApplication::getDrivingLicenseTypeOptions();
            $chronicDisease = JobApplication::getChronicDiseaseOptions();
            $drugUse = JobApplication::getDrugUseOptions();
            $alcoholConsumption = JobApplication::getAlcoholConsumptionOptions();
            $smoking = JobApplication::getSmokingOptions();
            $criminalRecord = JobApplication::getCriminalRecordOptions();
            $socialSecurity = JobApplication::getSocialSecurityOptions();
            $socialSecurityPreference = JobApplication::getSocialSecurityPreferenceOptions();
            $applicationChannel = JobApplication::getApplicationChannelOptions();
            $spouseTitle = JobApplication::getSpouseTitleOptions();

            // Get Guard Types
            $guardTypes = \App\Models\GuardType::where('parent_id', parentId())->get()->pluck('name', 'id');

            return view('job_application.edit', compact(
                'application',
                'gender',
                'educationLevel',
                'maritalStatus',
                'militaryStatus',
                'vehicleType',
                'drivingLicenseType',
                'chronicDisease',
                'drugUse',
                'alcoholConsumption',
                'smoking',
                'criminalRecord',
                'socialSecurity',
                'socialSecurityPreference',
                'applicationChannel',
                'spouseTitle',
                'guardTypes'
            ));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit job application')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'first_name' => 'required',
                    'last_name' => 'required',
                    'email' => [
                        'required',
                        'email',
                        Rule::unique('job_applications', 'email')->where('parent_id', parentId())->ignore($id),
                    ],
                    'phone_number' => 'required',
                    'position' => 'required',
                    'application_date' => 'required|date',
                ]
            );

            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first())->withInput();
            }

            $application = JobApplication::where('parent_id', parentId())->findOrFail($id);
            abort_if($application->screening_log !== null, 409);
            $data = $request->except(['parent_id', 'approved_by', 'approved_at', 'rejected_by', 'rejected_at', 'screening_log']);

            // Sanitize phone numbers (remove non-numeric characters)
            $phoneFields = ['phone_number', 'registered_phone', 'father_phone', 'mother_phone', 'spouse_phone', 'emergency_contact_phone'];
            foreach ($phoneFields as $field) {
                if (isset($data[$field])) {
                    $data[$field] = preg_replace('/\D/', '', $data[$field]);
                }
            }

            // Remove status from data - status should be managed separately via approval page
            unset($data['status']);

            // Update applicant_name from first_name + last_name
            if (!empty($data['first_name']) && !empty($data['last_name'])) {
                $data['applicant_name'] = trim($data['first_name'] . ' ' . $data['last_name']);
            }

            // Handle work_experiences JSON
            if ($request->has('work_experiences') && is_array($request->work_experiences)) {
                // Filter out empty entries and encode with JSON_UNESCAPED_UNICODE to preserve Thai characters
                $filteredExperiences = array_filter($request->work_experiences, function ($exp) {
                    return !empty($exp['company_name']) || !empty($exp['position']) || !empty($exp['duration']);
                });
                $data['work_experiences'] = !empty($filteredExperiences) ? json_encode(array_values($filteredExperiences), JSON_UNESCAPED_UNICODE) : null;
            }

            // Handle file uploads
            if ($request->hasFile('photo')) {
                if ($application->photo && \Storage::disk('public')->exists($application->photo)) {
                    \Storage::disk('public')->delete($application->photo);
                }
                $data['photo'] = $request->file('photo')->store('job_applications/photos', 'public');
            }

            // Handle other_documents update
            $otherDocuments = $application->other_documents ?? [];

            // Handle deletions
            if ($request->has('delete_other_documents')) {
                foreach ($request->delete_other_documents as $index) {
                    if (isset($otherDocuments[$index])) {
                        if (\Storage::disk('public')->exists($otherDocuments[$index]['path'])) {
                            \Storage::disk('public')->delete($otherDocuments[$index]['path']);
                        }
                        unset($otherDocuments[$index]);
                    }
                }
                $otherDocuments = array_values($otherDocuments);
            }

            // Handle additions
            if ($request->hasFile('other_documents')) {
                foreach ($request->file('other_documents') as $file) {
                    $originalName = $file->getClientOriginalName();
                    $extension = $file->getClientOriginalExtension();
                    $newName = 'JobApp-' . time() . '-' . uniqid() . '.' . $extension;

                    // Store with new name but keep original name for display
                    $path = $file->storeAs('job_applications/other_documents', $newName, 'public');

                    $otherDocuments[] = [
                        'name' => $file->getClientOriginalName(),
                        'path' => $path
                    ];
                }
            }
            $data['other_documents'] = $otherDocuments;

            $application->update($data);

            return redirect()->route('job-application.index')->with('success', __('Job application updated successfully.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function saveSignatures(Request $request, $id)
    {
        if (!\Auth::user()->can('edit job application')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), JobApplicationSignatureImageService::inlineSignatureRules());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $application = JobApplication::where('parent_id', parentId())->findOrFail($id);

        try {
            $this->jobApplicationSignatureImageService->syncInlineSignatures($application, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }

        $application->refresh();
        if (!$this->jobApplicationSignatureImageService->hasAnySignature($application)) {
            return redirect()->back()->with('error', __('กรุณาลงลายเซ็นอย่างน้อย 1 ช่อง'))->withInput();
        }

        return redirect()->back()->with('success', __('บันทึกลายเซ็นเรียบร้อย'));
    }

    public function destroy($id)
    {
        if (\Auth::user()->can('delete job application')) {
            $application = JobApplication::where('parent_id', parentId())->findOrFail($id);

            $reason = trim((string) request('reason'));
            if ($reason === '') {
                return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
            }

            try {
                // ยกเลิกแบบ soft delete — คงไฟล์เอกสาร/ลายเซ็นไว้เพื่อให้กู้คืนได้ (บันทึกเหตุผลใน void_histories)
                $application->void($reason, (int) \Auth::id());
            } catch (\InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            return redirect()->route('job-application.index')->with('success', __('Job application deleted successfully.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function document($id)
    {
        if (\Auth::user()->can('show job application')) {
            $application = JobApplication::with('approvedBy', 'rejectedBy')
                ->where('parent_id', parentId())
                ->findOrFail($id);

            // Ensure work_experiences is properly decoded from JSON string
            if (!is_array($application->work_experiences) && !empty($application->work_experiences)) {
                if (is_string($application->work_experiences)) {
                    $decoded = json_decode($application->work_experiences, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $application->work_experiences = $decoded;
                    } else {
                        $application->work_experiences = [];
                    }
                } else {
                    $application->work_experiences = [];
                }
            } elseif (empty($application->work_experiences)) {
                $application->work_experiences = [];
            }

            $guardTypes = \App\Models\GuardType::where('parent_id', parentId())->pluck('name', 'id');

            return view('job_application.document', compact('application', 'guardTypes'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function approve($id, JobApplicationGuardProvisioningService $jobApplicationGuardProvisioningService)
    {
        return \DB::transaction(function () use ($id, $jobApplicationGuardProvisioningService) {
            $application = JobApplication::where('parent_id', parentId())->lockForUpdate()->findOrFail($id);
            abort_unless($application->mayReview(auth()->user()), 403);
            $stage = $application->nextScreeningStage();
            if ($stage !== null) {
                $log = json_decode($application->screening_log ?? '[]', true);
                abort_if(in_array(auth()->id(), array_column($log, 'user'), true), 403);
                $log[] = ['stage'=>$stage, 'user'=>auth()->id(), 'at'=>now()->toIso8601String(), 'approved'=>true];
                $application->screening_log = json_encode($log);
                if ($stage !== 'Owner') {
                    $application->save();
                    $message = 'บันทึกแล้ว รอ '.$application->nextScreeningStage();
                    return request()->expectsJson() || request()->ajax()
                        ? response()->json(['status'=>'success', 'message'=>$message])
                        : back()->with('success', $message);
                }
            }


            // Create User from Application if not exists
            $existingUser = \App\Models\User::where('email', $application->email)->first();
            if (!$existingUser) {
                // Determine Role/Type from Guard Type Name
                $guardTypeModel = \App\Models\GuardType::where('id', $application->position)->where('parent_id', $application->parent_id)->first();
                $targetRoleName = $guardTypeModel ? $guardTypeModel->name : 'security guard';

                $role = \Spatie\Permission\Models\Role::where('parent_id', $application->parent_id)->where('name', $targetRoleName)->first();
                $userType = $role ? $role->name : ($guardTypeModel ? $guardTypeModel->name : ($stage === 'Owner' ? 'security guard' : 'user'));

                $newUser = new \App\Models\User();
                $newUser->name = $application->applicant_name
                    ?: buildGuardFullName(null, $application->first_name, $application->nickname, $application->last_name);
                if ($newUser->name === '') {
                    $newUser->name = trim(($application->first_name ?? '') . ' ' . ($application->last_name ?? ''));
                }
                $newUser->email = $application->email;
                $newUser->phone_number = $application->phone_number;
                // Password = Phone Number (digits only)
                $newUser->password = \Illuminate\Support\Facades\Hash::make(preg_replace('/\D/', '', $application->phone_number));
                $newUser->type = $userType;
                $newUser->parent_id = $application->parent_id;
                $newUser->lang = 'thai';
                $newUser->profile = 'avatar.jpg';
                $newUser->email_verified_at = now();
                $newUser->is_active = 1;
                $newUser->save();

                if ($role) {
                    $newUser->assignRole($role);
                }

                // Copy Photo to Profile
                if ($application->photo && \Illuminate\Support\Facades\Storage::disk('public')->exists($application->photo)) {
                    $extension = pathinfo($application->photo, PATHINFO_EXTENSION);
                    $newFileName = 'user_' . $newUser->id . '_' . time() . '.' . $extension;
                    try {
                        \Illuminate\Support\Facades\Storage::disk('public')->copy($application->photo, 'upload/profile/' . $newFileName);
                        $newUser->profile = $newFileName;
                        $newUser->save();
                    } catch (\Exception $e) {
                        \Log::error('Failed to copy profile photo for user ' . $newUser->id . ': ' . $e->getMessage());
                    }
                }

                // Create Guard Profile if type is security guard or derived from a Guard Type
                if ($userType == 'security guard' || $guardTypeModel) {
                    $latestGuard = \App\Models\Guard::where('parent_id', $application->parent_id)->max('guard_id');
                    $nextGuardId = $latestGuard ? ((int) $latestGuard + 1) : 1;

                    $guard = new \App\Models\Guard();
                    $guard->user_id = $newUser->id;
                    $guard->job_application_id = $application->id;
                    $guard->guard_id = $nextGuardId;
                    $guard->parent_id = $application->parent_id;
                    $jobApplicationGuardProvisioningService->applyAttributesFromApplication($guard, $application);

                    // Assign Guard Type from application position
                    $guard->guard_type = is_numeric($application->position) ? $application->position : 0;

                    $jobApplicationGuardProvisioningService->copyDocumentsFromApplication($guard, $application, $newUser->id);

                    $guard->save();
                }
            }

            $application->status = 'accepted';
            $application->approved_by = \Auth::id();
            $application->approved_at = now();
            $application->rejected_by = null;
            $application->rejected_at = null;
            $application->save();

            if (request()->ajax() || request()->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => __('Job application approved successfully.')
                ]);
            }

            return redirect()->route('job-application.index')->with('success', __('Job application approved successfully.'));
        });
    }

    public function reject(Request $request, $id)
    {
        return \DB::transaction(function () use ($id, $request) {
            $application = JobApplication::where('parent_id', parentId())->lockForUpdate()->findOrFail($id);
            abort_unless($application->mayReview(auth()->user()), 403);

            $reason = trim((string) $request->input('reject_reason'));
            if ($reason === '') {
                if (request()->ajax() || request()->expectsJson()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => __('กรุณาระบุเหตุผลการปฏิเสธ'),
                    ], 422);
                }

                return redirect()->back()->with('error', __('กรุณาระบุเหตุผลการปฏิเสธ'));
            }

            $stage = $application->nextScreeningStage();
            if ($stage !== null) {
                $log = json_decode($application->screening_log ?? '[]', true);
                abort_if(in_array(auth()->id(), array_column($log, 'user'), true), 403);
                $log[] = ['stage'=>$stage, 'user'=>auth()->id(), 'at'=>now()->toIso8601String(), 'approved'=>false];
                $application->screening_log = json_encode($log);
            }

            $application->status = 'rejected';
            $application->rejected_by = \Auth::id();
            $application->rejected_at = now();
            $application->reject_reason = $reason;
            $application->approved_by = null;
            $application->approved_at = null;
            $application->save();

            if (request()->ajax() || request()->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => __('Job application rejected successfully.')
                ]);
            }

            return redirect()->route('job-application.index')->with('success', __('Job application rejected successfully.'));
        });
    }

    private function generateApplicationNumber()
    {
        $lastApplication = JobApplication::where('parent_id', parentId())->latest()->first();
        $newNumber = 1;

        if ($lastApplication && preg_match('/FM-HR01-(\d+)/', $lastApplication->application_number, $matches)) {
            $newNumber = intval($matches[1]) + 1;
        }

        // Loop check to ensure uniqueness
        do {
            $applicationNumber = 'FM-HR01-' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
            $exists = JobApplication::where('application_number', $applicationNumber)
                ->where('parent_id', parentId())
                ->exists();

            if ($exists) {
                $newNumber++;
            }
        } while ($exists);

        return $applicationNumber;
    }
}

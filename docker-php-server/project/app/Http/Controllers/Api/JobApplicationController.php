<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\GuardType;
use App\Services\JobApplicationGuardProvisioningService;
use App\Services\JobApplicationNewApplicationLineRecipientService;
use App\Services\JobApplicationSignatureImageService;
use App\Services\LineMessagingService;
use App\Services\LineMessageTemplateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class JobApplicationController extends Controller
{
    protected LineMessagingService $lineMessagingService;
    protected LineMessageTemplateService $lineMessageTemplateService;
    protected JobApplicationNewApplicationLineRecipientService $jobApplicationNewApplicationLineRecipientService;

    public function __construct(
        LineMessagingService $lineMessagingService,
        LineMessageTemplateService $lineMessageTemplateService,
        JobApplicationNewApplicationLineRecipientService $jobApplicationNewApplicationLineRecipientService
    ) {
        $this->lineMessagingService = $lineMessagingService;
        $this->lineMessageTemplateService = $lineMessageTemplateService;
        $this->jobApplicationNewApplicationLineRecipientService = $jobApplicationNewApplicationLineRecipientService;
    }

    /**
     * รายการใบสมัครงานทั้งหมด (ต้อง auth)
     */
    public function index(Request $request)
    {
        $parentId = parentId();

        $query = JobApplication::where('parent_id', $parentId)
            ->select([
                'id', 'application_number', 'applicant_name', 'first_name', 'last_name',
                'email', 'phone_number', 'position', 'application_date', 'status',
                'photo', 'created_at',
            ])
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $perPage = min((int) $request->input('per_page', 6), 50);
        $paginated = $query->paginate($perPage);
        $applications = $paginated->items();

        $guardTypes = GuardType::where('parent_id', $parentId)->pluck('name', 'id');

        $data = collect($applications)->map(function ($app) use ($guardTypes) {
            return [
                'id' => $app->id,
                'application_number' => $app->application_number,
                'applicant_name' => $app->applicant_name,
                'email' => $app->email,
                'phone_number' => $app->phone_number,
                'position' => $app->position,
                'position_name' => $guardTypes[$app->position] ?? $app->position,
                'application_date' => $app->application_date?->format('Y-m-d'),
                'status' => $app->status,
                'photo_url' => $app->photo ? asset('storage/' . $app->photo) : null,
                'created_at' => $app->created_at?->toISOString(),
            ];
        })->values()->all();

        return response()->json([
            'status' => 'success',
            'data' => $data,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'total_pages' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ]);
    }

    /**
     * รายละเอียดใบสมัครงาน (ต้อง auth)
     */
    public function show(Request $request, $id)
    {
        $parentId = parentId();

        $application = JobApplication::where('parent_id', $parentId)->findOrFail($id);
        $guardTypes = GuardType::where('parent_id', $parentId)->pluck('name', 'id');

        $data = $application->toArray();
        $data['position_name'] = $guardTypes[$application->position] ?? $application->position;
        $data['photo_url'] = $application->photo ? asset('storage/' . $application->photo) : null;

        // แปลง other_documents ให้มี URL
        if (!empty($data['other_documents']) && is_array($data['other_documents'])) {
            $data['other_documents'] = array_map(function ($doc) {
                return [
                    'name' => $doc['name'] ?? '',
                    'path' => $doc['path'] ?? '',
                    'url' => isset($doc['path']) ? asset('storage/' . $doc['path']) : null,
                ];
            }, $data['other_documents']);
        }

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    /**
     * อนุมัติใบสมัคร (ต้อง auth และ users.type ที่อนุญาต — ดู User::canApproveJobApplication())
     * แนวทางเดียวกับ Web JobApplicationController::approve()
     */
    public function approve(Request $request, $id, JobApplicationGuardProvisioningService $jobApplicationGuardProvisioningService)
    {
        $user = $request->user();

        if (!$user->canApproveJobApplication()) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied.'], 403);
        }

        $parentId = parentId();
        $application = JobApplication::where('parent_id', $parentId)->findOrFail($id);

        // สร้าง User จากใบสมัครก่อน (เหมือน web controller)
        $existingUser = \App\Models\User::where('email', $application->email)->first();
        if (!$existingUser) {
            $guardTypeModel = GuardType::where('id', $application->position)
                ->where('parent_id', $application->parent_id)->first();
            $targetRoleName = $guardTypeModel ? $guardTypeModel->name : 'security guard';

            $role = \Spatie\Permission\Models\Role::where('parent_id', $application->parent_id)
                ->where('name', $targetRoleName)->first();
            $userType = $role ? $role->name : ($guardTypeModel ? $guardTypeModel->name : 'user');

            $newUser = new \App\Models\User();
            $newUser->name = $application->applicant_name
                ?: buildGuardFullName(null, $application->first_name, $application->nickname, $application->last_name);
            if ($newUser->name === '') {
                $newUser->name = trim(($application->first_name ?? '') . ' ' . ($application->last_name ?? ''));
            }
            $newUser->email = $application->email;
            $newUser->phone_number = $application->phone_number;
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
            if ($application->photo && Storage::disk('public')->exists($application->photo)) {
                $extension = pathinfo($application->photo, PATHINFO_EXTENSION);
                $newFileName = 'user_' . $newUser->id . '_' . time() . '.' . $extension;
                try {
                    Storage::disk('public')->copy($application->photo, 'upload/profile/' . $newFileName);
                    $newUser->profile = $newFileName;
                    $newUser->save();
                } catch (\Exception $e) {
                    Log::error('Failed to copy profile photo for user ' . $newUser->id . ': ' . $e->getMessage());
                }
            }

            // Create Guard Profile
            if ($userType == 'security guard' || $guardTypeModel) {
                $latestGuard = \App\Models\Guard::where('parent_id', $application->parent_id)->max('guard_id');
                $nextGuardId = $latestGuard ? ((int) $latestGuard + 1) : 1;

                $guard = new \App\Models\Guard();
                $guard->user_id = $newUser->id;
                $guard->job_application_id = $application->id;
                $guard->guard_id = $nextGuardId;
                $guard->parent_id = $application->parent_id;
                $jobApplicationGuardProvisioningService->applyAttributesFromApplication($guard, $application);
                $guard->guard_type = is_numeric($application->position) ? $application->position : 0;

                $jobApplicationGuardProvisioningService->copyDocumentsFromApplication($guard, $application, $newUser->id);

                $guard->save();
            }
        }

        // อัปเดตสถานะหลังจากสร้าง User เรียบร้อย
        $application->status = 'accepted';
        $application->approved_by = $user->id;
        $application->approved_at = now();
        $application->rejected_by = null;
        $application->rejected_at = null;
        $application->save();

        return response()->json([
            'status' => 'success',
            'message' => 'อนุมัติใบสมัครเรียบร้อยแล้ว',
        ]);
    }

    /**
     * ปฏิเสธใบสมัคร (ต้อง auth และ users.type ที่อนุญาต — ดู User::canApproveJobApplication())
     */
    public function reject(Request $request, $id)
    {
        $user = $request->user();

        if (!$user->canApproveJobApplication()) {
            return response()->json(['status' => 'error', 'message' => 'Permission Denied.'], 403);
        }

        $parentId = parentId();
        $application = JobApplication::where('parent_id', $parentId)->findOrFail($id);

        $application->status = 'rejected';
        $application->rejected_by = $user->id;
        $application->rejected_at = now();
        $application->approved_by = null;
        $application->approved_at = null;
        $application->save();

        return response()->json([
            'status' => 'success',
            'message' => 'ปฏิเสธใบสมัครเรียบร้อยแล้ว',
        ]);
    }

    /**
     * Super Admin: รายการใบสมัครทั้งหมดไม่กรอง parent_id
     */
    public function superAdminIndex(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'super admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $query = JobApplication::select([
                'id', 'application_number', 'applicant_name', 'first_name', 'last_name',
                'email', 'phone_number', 'position', 'application_date', 'status',
                'photo', 'parent_id', 'created_at',
            ])
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $perPage = min((int) $request->input('per_page', 5), 50);
        $paginated = $query->paginate($perPage);
        $applications = $paginated->items();
        $guardTypes = GuardType::pluck('name', 'id');

        $data = collect($applications)->map(function ($app) use ($guardTypes) {
            return [
                'id' => $app->id,
                'application_number' => $app->application_number,
                'applicant_name' => $app->applicant_name,
                'email' => $app->email,
                'phone_number' => $app->phone_number,
                'position' => $app->position,
                'position_name' => $guardTypes[$app->position] ?? $app->position,
                'application_date' => $app->application_date?->format('Y-m-d'),
                'status' => $app->status,
                'photo_url' => $app->photo ? asset('storage/' . $app->photo) : null,
                'parent_id' => $app->parent_id,
                'created_at' => $app->created_at?->toISOString(),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $data,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'total_pages' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ]);
    }

    /**
     * Super Admin: รายละเอียดใบสมัคร ไม่กรอง parent_id
     */
    public function superAdminShow(Request $request, $id)
    {
        $user = $request->user();

        if ($user->type !== 'super admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $application = JobApplication::findOrFail($id);
        $guardTypes = GuardType::pluck('name', 'id');

        $data = $application->toArray();
        $data['position_name'] = $guardTypes[$application->position] ?? $application->position;
        $data['photo_url'] = $application->photo ? asset('storage/' . $application->photo) : null;

        if (!empty($data['other_documents']) && is_array($data['other_documents'])) {
            $data['other_documents'] = array_map(function ($doc) {
                return [
                    'name' => $doc['name'] ?? '',
                    'path' => $doc['path'] ?? '',
                    'url' => isset($doc['path']) ? asset('storage/' . $doc['path']) : null,
                ];
            }, $data['other_documents']);
        }

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    /**
     * Super Admin: อนุมัติใบสมัคร ไม่กรอง parent_id
     */
    public function superAdminApprove(Request $request, $id, JobApplicationGuardProvisioningService $jobApplicationGuardProvisioningService)
    {
        $user = $request->user();

        if ($user->type !== 'super admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $application = JobApplication::findOrFail($id);

        $existingUser = \App\Models\User::where('email', $application->email)->first();
        if (!$existingUser) {
            $guardTypeModel = GuardType::where('id', $application->position)
                ->where('parent_id', $application->parent_id)->first();
            $targetRoleName = $guardTypeModel ? $guardTypeModel->name : 'security guard';

            $role = \Spatie\Permission\Models\Role::where('parent_id', $application->parent_id)
                ->where('name', $targetRoleName)->first();
            $userType = $role ? $role->name : ($guardTypeModel ? $guardTypeModel->name : 'user');

            $newUser = new \App\Models\User();
            $newUser->name = $application->applicant_name
                ?: buildGuardFullName(null, $application->first_name, $application->nickname, $application->last_name);
            if ($newUser->name === '') {
                $newUser->name = trim(($application->first_name ?? '') . ' ' . ($application->last_name ?? ''));
            }
            $newUser->email = $application->email;
            $newUser->phone_number = $application->phone_number;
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

            if ($application->photo && Storage::disk('public')->exists($application->photo)) {
                $extension = pathinfo($application->photo, PATHINFO_EXTENSION);
                $newFileName = 'user_' . $newUser->id . '_' . time() . '.' . $extension;
                try {
                    Storage::disk('public')->copy($application->photo, 'upload/profile/' . $newFileName);
                    $newUser->profile = $newFileName;
                    $newUser->save();
                } catch (\Exception $e) {
                    Log::error('Failed to copy profile photo for user ' . $newUser->id . ': ' . $e->getMessage());
                }
            }

            if ($userType == 'security guard' || $guardTypeModel) {
                $latestGuard = \App\Models\Guard::where('parent_id', $application->parent_id)->max('guard_id');
                $nextGuardId = $latestGuard ? ((int) $latestGuard + 1) : 1;

                $guard = new \App\Models\Guard();
                $guard->user_id = $newUser->id;
                $guard->job_application_id = $application->id;
                $guard->guard_id = $nextGuardId;
                $guard->parent_id = $application->parent_id;
                $jobApplicationGuardProvisioningService->applyAttributesFromApplication($guard, $application);
                $guard->guard_type = is_numeric($application->position) ? $application->position : 0;

                $jobApplicationGuardProvisioningService->copyDocumentsFromApplication($guard, $application, $newUser->id);

                $guard->save();
            }
        }

        $application->status = 'accepted';
        $application->approved_by = $user->id;
        $application->approved_at = now();
        $application->rejected_by = null;
        $application->rejected_at = null;
        $application->save();

        return response()->json([
            'status' => 'success',
            'message' => 'อนุมัติใบสมัครเรียบร้อยแล้ว',
        ]);
    }

    /**
     * Super Admin: ปฏิเสธใบสมัคร ไม่กรอง parent_id
     */
    public function superAdminReject(Request $request, $id)
    {
        $user = $request->user();

        if ($user->type !== 'super admin') {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $application = JobApplication::findOrFail($id);

        $application->status = 'rejected';
        $application->rejected_by = $user->id;
        $application->rejected_at = now();
        $application->approved_by = null;
        $application->approved_at = null;
        $application->save();

        return response()->json([
            'status' => 'success',
            'message' => 'ปฏิเสธใบสมัครเรียบร้อยแล้ว',
        ]);
    }

    /**
     * สมัครงาน (public, ไม่ต้อง auth)
     */
    public function store(Request $request, JobApplicationSignatureImageService $jobApplicationSignatureImageService)
    {
        $parentId = GuardType::find($request->input('position'))?->parent_id ?? 2;

        if ($request->has('id_card_number')) {
            $digits = preg_replace('/\D/', '', (string) $request->input('id_card_number'));
            $request->merge(['id_card_number' => $digits]);
        }

        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('job_applications', 'email')->where('parent_id', $parentId),
            ],
            'phone_number' => 'required|string|max:20',
            'position' => 'required|integer|exists:guard_types,id',
            'application_date' => 'required|date',
            'expected_salary' => 'required|numeric|min:0|max:99999999',
            'available_start_date' => 'required|date_format:Y-m-d',
            'nickname' => 'required|string|max:255',
            'age' => 'required|integer|min:1|max:120',
            'date_of_birth' => 'required|date_format:Y-m-d',
            'gender' => ['required', Rule::in(['male', 'female', 'other'])],
            'nationality' => 'required|string|max:255',
            'religion' => 'required|string|max:255',
            'id_card_number' => ['required', 'regex:/^\d{13}$/', function ($attribute, $value, $fail): void {
                if (!$this->passesThaiCitizenChecksum(is_string($value) ? $value : '')) {
                    $fail('เลขบัตรประชาชนไม่ถูกต้อง');
                }
            }],
            'id_card_issued_date' => 'required|date_format:Y-m-d',
            'id_card_expiry_date' => 'required|date_format:Y-m-d',
            'preferred_location_province' => 'required|string|max:255',
            'preferred_location_district' => 'required|string|max:255',
            'registered_house_number' => 'required|string|max:255',
            'registered_moo' => 'required|string|max:50',
            'registered_road' => 'required|string|max:255',
            'registered_province' => 'required|string|max:255',
            'registered_district' => 'required|string|max:255',
            'registered_subdistrict' => 'required|string|max:255',
            'registered_zip_code' => 'required|string|max:10',
            'registered_country' => 'required|string|max:100',
            'registered_phone' => 'required|string|max:20',
            'father_first_name' => 'required|string|max:255',
            'father_last_name' => 'required|string|max:255',
            'father_address' => 'required|string|max:65535',
            'father_phone' => 'required|string|max:20',
            'mother_first_name' => 'required|string|max:255',
            'mother_last_name' => 'required|string|max:255',
            'mother_address' => 'required|string|max:65535',
            'mother_phone' => 'required|string|max:20',
            'emergency_contact_first_name' => 'required|string|max:255',
            'emergency_contact_last_name' => 'required|string|max:255',
            'emergency_contact_address' => 'required|string|max:65535',
            'emergency_contact_phone' => 'required|string|max:20',
            'marital_status' => ['required', Rule::in(['single', 'married', 'divorced', 'other'])],
            'marital_status_other' => 'nullable|string|max:255|required_if:marital_status,other',
            'spouse_title' => ['nullable', 'required_if:marital_status,married', Rule::in(['mr', 'mrs', 'miss'])],
            'spouse_first_name' => 'nullable|string|max:255|required_if:marital_status,married',
            'spouse_last_name' => 'nullable|string|max:255|required_if:marital_status,married',
            'spouse_address' => 'nullable|string|max:65535|required_if:marital_status,married',
            'spouse_phone' => 'nullable|string|max:20|required_if:marital_status,married',
            'military_status' => ['required', Rule::in(['completed', 'not_completed'])],
            'military_reason' => 'nullable|string|max:65535|required_if:military_status,not_completed',
            'education_level' => ['required', Rule::in(['high_school', 'diploma', 'bachelor', 'master', 'doctorate'])],
            'education_institution' => 'required|string|max:255',
            'education_graduation_year' => 'required|string|max:64',
            'education_district' => 'required|string|max:255',
            'education_province' => 'required|string|max:255',
            'vehicle_type' => ['required', Rule::in(['none', 'motorcycle', 'car', 'other'])],
            'vehicle_type_other' => 'nullable|string|max:255|required_if:vehicle_type,other',
            'driving_license_type' => ['required', Rule::in(['none', 'motorcycle', 'car', 'other'])],
            'chronic_disease' => ['required', Rule::in(['no', 'yes'])],
            'chronic_disease_detail' => 'nullable|string|max:65535|required_if:chronic_disease,yes',
            'criminal_record' => ['required', Rule::in(['no', 'yes'])],
            'criminal_details' => 'nullable|string|max:65535|required_if:criminal_record,yes',
            'social_security' => ['required', Rule::in(['yes', 'no'])],
            'social_security_hospital' => 'nullable|string|max:255|required_if:social_security,yes',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:' . fileMaxKb('image'),
            'other_documents.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload'),
            'signature_applicant' => 'required|string|max:750000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $data = $request->all();
            $data['application_number'] = $this->generateApplicationNumber();
            $data['parent_id'] = 2;
            $data['status'] = 'pending';

            $phoneFields = ['phone_number', 'registered_phone', 'father_phone', 'mother_phone', 'spouse_phone', 'emergency_contact_phone'];
            foreach ($phoneFields as $field) {
                if (isset($data[$field])) {
                    $data[$field] = preg_replace('/\D/', '', $data[$field]);
                }
            }

            $data['applicant_name'] = trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''));

            if ($request->has('work_experiences')) {
                $rawExperiences = $request->input('work_experiences');
                if (is_string($rawExperiences)) {
                    $decoded = json_decode($rawExperiences, true);
                    $rawExperiences = json_last_error() === JSON_ERROR_NONE ? $decoded : null;
                }
                if (is_array($rawExperiences)) {
                    $filteredExperiences = array_filter($rawExperiences, function ($exp) {
                        return !empty($exp['company_name']) || !empty($exp['position']) || !empty($exp['duration']);
                    });
                    $data['work_experiences'] = !empty($filteredExperiences)
                        ? json_encode(array_values($filteredExperiences), JSON_UNESCAPED_UNICODE)
                        : null;
                }
            }

            if ($request->hasFile('photo')) {
                $data['photo'] = $request->file('photo')->store('job_applications/photos', 'public');
            }

            if ($request->hasFile('other_documents')) {
                $otherDocuments = [];
                foreach ($request->file('other_documents') as $file) {
                    $originalName = $file->getClientOriginalName();
                    $path = $file->store('job_applications/other_documents', 'public');
                    $otherDocuments[] = ['name' => $originalName, 'path' => $path];
                }
                $data['other_documents'] = $otherDocuments;
            }

            $application = JobApplication::create($data);

            $jobApplicationSignatureImageService->syncApplicantSignatureFromMobile($application, $request);

            // ส่ง LINE ไปยังผู้มีสิทธิ์ manage job application (รวม HR ตามที่มอบสิทธิ์) ที่ผูก LINE แล้ว
            try {
                $applicationParentId = (int) $application->parent_id;
                $targetUsers = $this->jobApplicationNewApplicationLineRecipientService
                    ->usersForNewApplicationNotification($applicationParentId);

                $lineUserIds = $targetUsers->pluck('line_user_id')->toArray();

                if (!empty($lineUserIds)) {
                    $message = $this->lineMessageTemplateService->getNewJobApplicationMessage($application);
                    $this->lineMessagingService->multicast($lineUserIds, $message, null, 'job_application');
                } else {
                    Log::info('Job application created but no users with LINE connected to notify.');
                }
            } catch (\Exception $e) {
                Log::error('Job Application LINE Notification Error: ' . $e->getMessage());
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Job application submitted successfully.',
                'application' => $application,
            ], 201);
        } catch (\Exception $e) {
            Log::error('Job Application API Error: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'An unexpected error occurred.'], 500);
        }
    }

    private function generateApplicationNumber()
    {
        $lastApplication = JobApplication::latest()->first();
        $newNumber = 1;

        if ($lastApplication && preg_match('/FM-HR01-(\d+)/', $lastApplication->application_number, $matches)) {
            $newNumber = intval($matches[1]) + 1;
        }

        do {
            $applicationNumber = 'FM-HR01-' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
            $exists = JobApplication::where('application_number', $applicationNumber)->exists();
            if ($exists) {
                $newNumber++;
            }
        } while ($exists);

        return $applicationNumber;
    }

    private function passesThaiCitizenChecksum(string $id): bool
    {
        if (!preg_match('/^\d{13}$/', $id)) {
            return false;
        }
        $sum = 0;
        for ($i = 0; $i < 12; ++$i) {
            $sum += (int) $id[$i] * (13 - $i);
        }

        return ((11 - ($sum % 11)) % 10) === (int) $id[12];
    }
}

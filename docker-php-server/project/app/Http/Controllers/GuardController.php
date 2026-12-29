<?php

namespace App\Http\Controllers;

use App\Exports\GuardImportTemplateExport;
use App\Http\Requests\GuardIndexRequest;
use App\Services\GuardExportService;
use App\Services\GuardHistoryDocumentService;
use App\Services\GuardListService;
use App\Services\PublicDiskUploadService;
use App\Services\ReplacementGuardAvailabilityService;
use App\Models\Contract;
use App\Models\GeneralSetting;
use App\Models\Guard;
use App\Models\GuardArms;
use App\Models\GuardTraining;
use App\Models\GuardType;
use App\Models\Notification;
use App\Models\Scheduling;
use App\Models\Subscription;
use App\Models\User;
use App\Rules\EmailOrPhone;
use App\Support\BuddhistEraYearNormalizer;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

class GuardController extends Controller
{
    public function index(GuardIndexRequest $request, GuardListService $guardListService)
    {
        if (\Auth::user()->can('manage guard')) {
            $tenantId = parentId();
            $restrictUserIds = $this->guardIndexRestrictUserIds($tenantId);
            $filters = $request->validated();
            $guards = $guardListService->getPaginatedForIndex($tenantId, $filters, $restrictUserIds);
            $guardTypes = GuardType::query()
                ->where('parent_id', $tenantId)
                ->orderBy('name')
                ->pluck('name', 'id');
            $filterClients = collect();
            if (auth()->user()->type !== 'client') {
                $filterClients = User::query()
                    ->where('parent_id', $tenantId)
                    ->where('type', 'client')
                    ->orderBy('name')
                    ->get(['id', 'name']);
            }

            return view('guard.index', compact('guards', 'guardTypes', 'filterClients'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    /**
     * @return array<int>|null
     */
    private function guardIndexRestrictUserIds(int $tenantId): ?array
    {
        if (auth()->user()->type !== 'client') {
            return null;
        }

        $ids = Scheduling::query()
            ->where('parent_id', $tenantId)
            ->where('client', auth()->id())
            ->whereDate('start_date', '<=', now())
            ->whereDate('end_date', '>=', now())
            ->pluck('guard_id')
            ->all();

        return $ids;
    }

    /**
     * ส่งออกรายการพนักงานรักษาความปลอดภัยเป็น Excel (ข้อมูลตามรายการ + ฟิลด์เทมเพลตนำเข้า)
     */
    public function exportExcel(GuardIndexRequest $request, GuardExportService $guardExportService)
    {
        if (!\Auth::user()->can('manage guard')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $export = $guardExportService->createGuardListExport(parentId(), $request->validated());
        $filename = 'guards_export_' . date('Y-m-d_His') . '.xlsx';

        return Excel::download($export, $filename, \Maatwebsite\Excel\Excel::XLSX);
    }

    public function create()
    {
        if (\Auth::user()->can('create guard')) {
            $guardNumber = $this->guardNumber();
            $gender = Guard::$gender;
            $namePrefixes = Guard::getNamePrefixesForForm();
            $guardType = GuardType::where('parent_id', parentId())->get()->pluck('name', 'id');
            $contract = getSettingsValByName('contract');
            $banks = \App\Support\ThaiBankCatalog::options(parentId());
            return view('guard.create', compact('guardNumber', 'gender', 'namePrefixes', 'guardType', 'contract', 'banks'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function store(Request $request, PublicDiskUploadService $publicDiskUpload)
    {
        if (\Auth::user()->can('create guard')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'first_name' => 'required',
                    'last_name' => 'required',
                    'email' => ['required', new EmailOrPhone(), 'max:255', Rule::unique('users')],
                    'phone_number' => 'required',
                    'gender' => 'required',
                    'dob' => 'required',
                    'height' => 'required',
                    'weight' => 'required',
                    'province' => 'required',
                    'zip_code' => 'required',
                    'language' => 'required|in:thai,english',
                    'join_date' => 'required',
                    'ot_pay_per_day' => 'nullable|numeric|min:0',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first())->withInput();
            }

            $ids = parentId();
            $authUser = \App\Models\User::find($ids);
            $totalGuard = $authUser->totalGuard();
            $subscription = Subscription::find($authUser->subscription);
            if ($totalGuard >= $subscription->guard_limit && $subscription->guard_limit != 0) {
                return redirect()->back()->with('error', __('Your guard limit is over, please upgrade your subscription.'));
            }
            $userRole = Role::where('parent_id', parentId())->where('name', 'security guard')->first();
            $guard = new User();
            $guard->name = buildGuardFullName($request->name_prefix, $request->first_name, $request->middle_name, $request->last_name);
            $guard->email = $request->email;
            $guard->phone_number = $request->phone_number;
            $guard->password = \Hash::make(123456);
            $guard->type = $userRole->name;
            $guard->profile = 'avatar.jpg';
            $guard->lang = $request->language ?? 'thai';
            $guard->parent_id = parentId();
            $guard->is_active = $request->boolean('is_active') ? 1 : 0;
            $guard->email_verified_at = now();
            $guard->save();
            $guard->assignRole($userRole);

            if ($this->isValidUploadedFile($request->file('profile'))) {
                $guard->profile = $publicDiskUpload->store($request->file('profile'), 'upload/profile');
                $guard->save();
            }

            if (!empty($guard)) {
                $guardDetail = new Guard();
                if ($this->isValidUploadedFile($request->file('document'))) {
                    $guardDetail->document = $publicDiskUpload->store($request->file('document'), 'upload/document');
                }

                $guardDetail->user_id = $guard->id;
                $guardDetail->guard_id = $this->guardNumber();
                $guardDetail->guard_type = $request->guard_type;
                $guardDetail->dob = $request->dob;
                $guardDetail->gender = $request->gender;
                $guardDetail->height = $request->height;
                $guardDetail->weight = $request->weight;
                $guardDetail->name_prefix = $request->name_prefix;
                $guardDetail->first_name = $request->first_name;
                $guardDetail->middle_name = $request->middle_name;
                $guardDetail->last_name = $request->last_name;
                $guardDetail->address_no = $request->address_no;
                $guardDetail->address_moo = $request->address_moo;
                $guardDetail->address_soi = $request->address_soi;
                $guardDetail->address_road = $request->address_road;
                $guardDetail->subdistrict = $request->subdistrict;
                $guardDetail->district = $request->district;
                $guardDetail->province = $request->province;
                $guardDetail->city = $request->subdistrict ?: $request->province;
                $guardDetail->language = $request->language;
                $guardDetail->join_date = BuddhistEraYearNormalizer::joinDateYearToGregorianDateString((string) $request->join_date) ?? $request->join_date;
                $guardDetail->state = $request->district;
                $guardDetail->country = $request->country ?? 'ไทย';
                $guardDetail->zip_code = $request->zip_code;
                $guardDetail->address = buildGuardFullAddress($request->address_no, $request->address_moo, $request->address_soi, $request->address_road, $request->subdistrict, $request->district, $request->province, $request->zip_code) ?: $request->address;
                $guardDetail->notes = $request->notes;
                $guardDetail->pay_per_hour = $request->pay_per_hour;
                $guardDetail->ot_pay_per_day = is_numeric($request->input('ot_pay_per_day')) ? (float) $request->input('ot_pay_per_day') : 0;
                $guardDetail->bank_name = $request->bank_name;
                $guardDetail->bank_account_number = normalizeBankAccountNumber($request->bank_account_number);
                $guardDetail->bank_account_holder = $request->bank_account_holder;
                $guardDetail->tax_id = normalizeTaxId($request->tax_id);
                $guardDetail->deduct_social_security = $request->boolean('deduct_social_security');
                $guardDetail->deduct_withholding_tax = $request->boolean('deduct_withholding_tax');
                $guardDetail->parent_id = parentId();
                $guardDetail->save();
            }

            $Contract = new Contract();
            $Contract->user_id = $guard->id;
            $Contract->contract = $request->contract;
            $Contract->parent_id = parentId();
            $Contract->save();

            $module = 'guard_create';
            $notification = Notification::where('parent_id', parentId())->where('module', $module)->first();
            $setting = settings();
            $errorMessage = '';
            if (!empty($notification)) {
                $notificationResponse = MessageReplace($notification, $guardDetail->id);
                $datas = [
                    'subject' => $notificationResponse['subject'],
                    'message' => $notificationResponse['message'],
                    'module'  => $module,
                    'logo'    => $setting['company_logo'],
                ];

                $to = $request->email;
                if ($notification->enabled_email == 1) {
                    $response = commonEmailSend($to, $datas);
                    if ($response['status'] == 'error') {
                        $errorMessage = $response['message'];
                    }
                }

                if ($notification->enabled_sms == 1) {
                    $twilio_sid = getSettingsValByName('twilio_sid');
                    if (!empty($twilio_sid)) {
                        send_twilio_msg($request->phone_number, $notificationResponse['sms_message']);
                    }
                }
            }


            return redirect()->route('guard.index')->with('success', __('Guard successfully created.') . '</br>' . $errorMessage);
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }



    public function show($ids)
    {
        if (\Auth::user()->can('show guard')) {
            $id = Crypt::decrypt($ids);
            $guard = User::find($id);
            return view('guard.show', compact('guard'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    /**
     * เอกสารประวัติรปภ.: จากใบสมัคร (ถ้ามีการเชื่อม) หรือแบบฟอร์มบริษัทจากข้อมูลระบบ
     */
    public function historyDocument($id, GuardHistoryDocumentService $guardHistoryDocumentService)
    {
        if (! \Auth::user()->can('show guard')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $guardUser = User::where('id', $id)->where('parent_id', parentId())->first();
        if (! $guardUser) {
            return redirect()->back()->with('error', __('Guard not found.'));
        }

        $guardUser->loadMissing('guards');

        $application = $guardHistoryDocumentService->findLinkedJobApplication($guardUser);
        if ($application !== null) {
            $application->loadMissing('approvedBy');
            $paperData = $guardHistoryDocumentService->buildApplicationPaperViewData($application);

            return view('guard.history-document', array_merge($paperData, [
                'fromJobApplication' => true,
                'guardUser' => $guardUser,
            ]));
        }

        $guardUser->load(['guards.types', 'trainings', 'arms']);

        return view('guard.history-document', [
            'fromJobApplication' => false,
            'guardUser' => $guardUser,
            'settings' => settings(),
        ]);
    }



    public function edit($ids)
    {
        if (\Auth::user()->can('edit guard')) {
            $id = Crypt::decrypt($ids);
            $guard = User::find($id);
            $gender = Guard::$gender;
            $namePrefixes = Guard::getNamePrefixesForForm();
            $guardType = GuardType::where('parent_id', parentId())->get()->pluck('name', 'id');
            $banks = \App\Support\ThaiBankCatalog::options(parentId());
            $guardBank = !empty($guard->guards) ? $guard->guards->bank_name : '';
            if ($guardBank && !isset($banks[$guardBank])) {
                $banks = [$guardBank => $guardBank] + $banks;
            }
            $guardData = $this->getGuardFormData($guard);
            $guardDetail = $guard->guards;
            $dobForInput = $guardDetail && $guardDetail->dob
                ? (BuddhistEraYearNormalizer::joinDateYearToGregorianDateString((string) $guardDetail->dob) ?? '')
                : '';
            $joinDateForInput = $guardDetail && $guardDetail->join_date
                ? (BuddhistEraYearNormalizer::joinDateYearToGregorianDateString((string) $guardDetail->join_date) ?? '')
                : '';

            return view('guard.edit', compact(
                'gender',
                'namePrefixes',
                'guard',
                'guardType',
                'banks',
                'guardData',
                'dobForInput',
                'joinDateForInput'
            ));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function update(Request $request, $id, PublicDiskUploadService $publicDiskUpload)
    {

        if (\Auth::user()->can('edit guard')) {
            $id = decrypt($id);

            $validator = \Validator::make(
                $request->all(),
                [
                    'first_name' => 'required',
                    'last_name' => 'required',
                    'email' => ['required', new EmailOrPhone(), 'max:255', Rule::unique('users', 'email')->ignore($id)],
                    'phone_number' => 'required',
                    'gender' => 'required',
                    'dob' => 'nullable|date',
                    'height' => 'required',
                    'weight' => 'required',
                    'province' => 'required',
                    'zip_code' => 'required',
                    'language' => 'required|in:thai,english',
                    'join_date' => 'nullable|date',
                    'ot_pay_per_day' => 'nullable|numeric|min:0',
                    'password' => 'nullable|string|min:8|confirmed',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first())->withInput();
            }

            if ($request->filled('password') && \App\Support\PhonePassword::matches($request->input('password'), $request->input('phone_number'))) {
                return redirect()->back()->with('error', 'รหัสผ่านต้องไม่ตรงกับเบอร์โทรศัพท์')->withInput($request->except('password', 'password_confirmation'));
            }


            $guard = User::find($id);

            $guard->name = buildGuardFullName($request->name_prefix, $request->first_name, $request->middle_name, $request->last_name);
            $guard->email = $request->email;
            $guard->phone_number = $request->phone_number;
            $guard->lang = $request->language ?? 'thai';
            $guard->is_active = $request->boolean('is_active') ? 1 : 0;
            if ($request->filled('password')) {
                $guard->password = \Hash::make($request->password);
            }
            $guard->save();
            if ($this->isValidUploadedFile($request->file('profile'))) {
                $guard->profile = $publicDiskUpload->store($request->file('profile'), 'upload/profile');
                $guard->save();
            }

            if (!empty($guard)) {
                $guardDetail = Guard::where('user_id', $guard->id)->first();
                if ($this->isValidUploadedFile($request->file('document'))) {
                    $guardDetail->document = $publicDiskUpload->store($request->file('document'), 'upload/document');
                }
                $guardDetail->guard_type = $request->guard_type;
                if ($request->filled('dob')) {
                    $guardDetail->dob = BuddhistEraYearNormalizer::joinDateYearToGregorianDateString((string) $request->dob)
                        ?? $request->dob;
                }
                $guardDetail->gender = $request->gender;
                $guardDetail->height = $request->height;
                $guardDetail->weight = $request->weight;
                $guardDetail->name_prefix = $request->name_prefix;
                $guardDetail->first_name = $request->first_name;
                $guardDetail->middle_name = $request->middle_name;
                $guardDetail->last_name = $request->last_name;
                $guardDetail->address_no = $request->address_no;
                $guardDetail->address_moo = $request->address_moo;
                $guardDetail->address_soi = $request->address_soi;
                $guardDetail->address_road = $request->address_road;
                $guardDetail->subdistrict = $request->subdistrict;
                $guardDetail->district = $request->district;
                $guardDetail->province = $request->province;
                $guardDetail->city = $request->subdistrict ?: $request->province;
                $guardDetail->language = $request->language;
                if ($request->filled('join_date')) {
                    $guardDetail->join_date = BuddhistEraYearNormalizer::joinDateYearToGregorianDateString((string) $request->join_date)
                        ?? $request->join_date;
                }
                $guardDetail->state = $request->district;
                $guardDetail->country = $request->country ?? 'ไทย';
                $guardDetail->zip_code = $request->zip_code;
                $guardDetail->address = buildGuardFullAddress($request->address_no, $request->address_moo, $request->address_soi, $request->address_road, $request->subdistrict, $request->district, $request->province, $request->zip_code) ?: $request->address;
                $guardDetail->notes = $request->notes;
                $guardDetail->pay_per_hour = $request->pay_per_hour;
                $guardDetail->ot_pay_per_day = is_numeric($request->input('ot_pay_per_day')) ? (float) $request->input('ot_pay_per_day') : 0;
                $guardDetail->bank_name = $request->bank_name;
                $guardDetail->bank_account_number = normalizeBankAccountNumber($request->bank_account_number);
                $guardDetail->bank_account_holder = $request->bank_account_holder;
                $guardDetail->tax_id = normalizeTaxId($request->tax_id);
                $guardDetail->deduct_social_security = $request->boolean('deduct_social_security');
                $guardDetail->deduct_withholding_tax = $request->boolean('deduct_withholding_tax');
                $guardDetail->save();
            }

            return redirect()->route('guard.index')->with('success', __('Guard successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function destroy($id, ReplacementGuardAvailabilityService $replacementGuardAvailabilityService)
    {
        if (\Auth::user()->can('delete guard')) {
            $id = decrypt($id);

            $guard = User::find($id);
            if (!$guard) {
                return redirect()->back()->with('error', __('Guard not found.'));
            }
            if ($replacementGuardAvailabilityService->guardHasActiveOrFutureWorkAssignments(parentId(), (int) $guard->id)) {
                return redirect()->back()->with('error', __('Cannot delete guard: there are active or future rows in scheduling for this guard.'));
            }

            $reason = trim((string) request('reason'));
            if ($reason === '') {
                return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
            }

            $guardDetail = Guard::where('parent_id', parentId())->where('user_id', $guard->id)->first();
            try {
                if ($guardDetail) {
                    $guardDetail->void($reason, (int) \Auth::id());
                }
            } catch (\InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            // ปิดการใช้งานบัญชีและตัดสิทธิ์ token แต่ไม่ลบ users row
            $guard->is_active = 0;
            $guard->save();
            $guard->tokens()->delete();

            return redirect()->route('guard.index')->with('success', __('Guard successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }

    /**
     * hasFile() ใช้ isValidFile() ที่เช็ค getPath() !== '' ซึ่งบน Windows อาจเป็นค่าว่างแม้อัปโหลดสำเร็จ
     */
    private function isValidUploadedFile($file): bool
    {
        return $file instanceof UploadedFile && $file->isValid();
    }

    /**
     * Get guard form data with backward compat for old records (name/address)
     */
    private function getGuardFormData(User $guard): object
    {
        $g = $guard->guards;
        $firstName = optional($g)->first_name;
        $lastName = optional($g)->last_name;
        if (empty($firstName) && empty($lastName) && !empty($guard->name)) {
            $parts = preg_split('/\s+/u', trim($guard->name), -1, PREG_SPLIT_NO_EMPTY);
            $firstName = $parts[0] ?? $guard->name;
            $lastName = (count($parts) > 1) ? $parts[count($parts) - 1] : $firstName;
        }
        return (object) [
            'first_name' => $firstName,
            'middle_name' => optional($g)->middle_name,
            'last_name' => $lastName,
            'address_no' => optional($g)->address_no,
            'address_moo' => optional($g)->address_moo,
            'address_soi' => optional($g)->address_soi,
            'address_road' => optional($g)->address_road,
            'subdistrict' => optional($g)->subdistrict ?? optional($g)->city,
            'district' => optional($g)->district ?? optional($g)->state,
            'province' => optional($g)->province ?? optional($g)->state,
        ];
    }

    public function guardNumber()
    {
        return \Illuminate\Support\Facades\DB::transaction(function () {
            $max = Guard::where('parent_id', parentId())
                ->lockForUpdate()
                ->max('guard_id');

            return $max === null ? 1 : ((int) $max) + 1;
        }, 3);
    }

    public function importTemplate()
    {
        if (\Auth::user()->can('create guard')) {
            return Excel::download(new GuardImportTemplateExport(), 'guard_import_template.xlsx', \Maatwebsite\Excel\Excel::XLSX);
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function import(Request $request)
    {
        if (!\Auth::user()->can('create guard')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $request->validate([
            'import_file' => 'required|file|mimes:csv,txt,xlsx|max:' . fileMaxKb('upload'),
        ]);

        $deductionDefaultBatch = [false, false];

        $file = $request->file('import_file');
        $path = $file->getRealPath();
        $extension = strtolower($file->getClientOriginalExtension());

        if (in_array($extension, ['xlsx', 'xls'])) {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $dataSheet = null;
            foreach ($spreadsheet->getAllSheets() as $s) {
                if ($s->getSheetState() === \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN) {
                    continue;
                }
                $firstRow = $s->rangeToArray('A1:' . $s->getHighestColumn() . '1', null, true, true, false)[0] ?? [];
                if (in_array('อีเมล', $firstRow) || in_array('email', $firstRow)) {
                    $dataSheet = $s;
                    break;
                }
            }
            $sheet = $dataSheet ?? $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();
        } else {
            $rows = array_map('str_getcsv', file($path));
        }

        if (empty($rows)) {
            return redirect()->back()->with('error', __('File is empty.'));
        }

        $header = array_map(function ($h) {
            $v = is_scalar($h) ? (string) $h : '';
            return trim(preg_replace('/^\xEF\xBB\xBF/', '', $v));
        }, $rows[0]);
        $col = fn ($th, $en) => (array_search($th, $header) !== false) ? array_search($th, $header) : array_search($en, $header);
        $hasLastname = array_search('นามสกุล', $header) !== false || array_search('last_name', $header) !== false;
        $cols = [
            'name' => $hasLastname ? false : $col('ชื่อ', 'name'),
            'name_prefix' => $col('คำนำหน้าชื่อ', 'name_prefix'),
            'first_name' => $hasLastname ? $col('ชื่อ', 'first_name') : false,
            'middle_name' => $col('ชื่อกลาง', 'middle_name'),
            'last_name' => $col('นามสกุล', 'last_name'),
            'email' => $col('อีเมล', 'email'),
            'phone' => $col('หมายเลขโทรศัพท์', 'phone'),
            'gender' => $col('เพศ', 'gender'),
            'dob' => $col('วันเกิด', 'dob'),
            'height' => $col('ส่วนสูง', 'height'),
            'weight' => $col('น้ำหนัก', 'weight'),
            'join_date' => $col('วันที่เข้าร่วม', 'join_date'),
            'pay_per_hour' => $col('จ่ายต่อชั่วโมง', 'pay_per_hour'),
            'ot_pay_per_day' => $col('ค่าโอทีต่อวัน', 'ot_pay_per_day'),
            'address_no' => $col('เลขที่', 'address_no'),
            'address_moo' => $col('หมู่ที่', 'address_moo'),
            'address_soi' => $col('ซอย', 'address_soi'),
            'address_road' => $col('ถนน', 'address_road'),
            'subdistrict' => $col('ตำบล', 'subdistrict'),
            'district' => $col('อำเภอ', 'district'),
            'province' => $col('จังหวัด', 'province'),
            'city' => $col('เมือง', 'city'),
            'state' => $col('รัฐ/จังหวัด', 'state'),
            'country' => $col('ประเทศ', 'country'),
            'zip_code' => $col('รหัสไปรษณีย์', 'zip_code'),
            'address' => $col('ที่อยู่', 'address'),
            'notes' => $col('หมายเหตุ', 'notes'),
            'bank_name' => $col('ชื่อธนาคาร', 'bank_name'),
            'bank_account_number' => $col('เลขที่บัญชี', 'bank_account_number'),
            'bank_account_holder' => $col('ชื่อเจ้าของบัญชี', 'bank_account_holder'),
            'tax_id' => $col('เลขประจำตัวผู้เสียภาษีอากร', 'tax_id'),
            'deduction_mode' => $col('การหักเงิน', 'deduction_mode'),
        ];

        $hasName = $cols['name'] !== false;
        $hasNameParts = $cols['first_name'] !== false && $cols['last_name'] !== false;
        if (!$hasName && !$hasNameParts) {
            return redirect()->back()->with('error', __('CSV must have ชื่อ+นามสกุล or ชื่อเต็ม column.'));
        }
        if ($cols['email'] === false) {
            return redirect()->back()->with('error', __('CSV must have อีเมล column.'));
        }

        $parentId = parentId();
        $authUser = \App\Models\User::find($parentId);
        $totalGuard = $authUser->totalGuard();
        $subscription = Subscription::find($authUser->subscription);
        $userRole = Role::where('parent_id', $parentId)->where('name', 'security guard')->first();
        if (!$userRole) {
            return redirect()->back()->with('error', __('Security guard role not found.'));
        }

        $guardType = GuardType::where('parent_id', $parentId)
            ->whereRaw('LOWER(name) LIKE ?', ['%security%'])
            ->first();
        if (!$guardType) {
            $guardType = GuardType::where('parent_id', $parentId)->first();
        }

        $contract = getSettingsValByName('contract') ?? '';
        $settings = GeneralSetting::getForParent($parentId);
        $defaultPayPerHour = (float) ($settings['rate_hourly'] ?? 0);

        $updateExisting = $request->has('update_existing') && $request->update_existing;
        $deductionColumnPresent = $cols['deduction_mode'] !== false;
        $createdList = [];
        $updatedList = [];
        $failedList = [];

        $parseDate = function ($val) {
            if (empty($val)) {
                return null;
            }
            $d = \DateTime::createFromFormat('d/m/Y', $val);
            if (! $d) {
                return null;
            }
            $ymd = $d->format('Y-m-d');

            return BuddhistEraYearNormalizer::joinDateYearToGregorianDateString($ymd) ?? $ymd;
        };

        $normalizeGender = function ($val) {
            $val = trim((string) $val);
            $map = ['ชาย' => 'Male', 'หญิง' => 'Female'];
            return $map[$val] ?? (in_array($val, ['Male', 'Female']) ? $val : 'Male');
        };

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (count($row) < 2) {
                continue;
            }

            $get = function ($key) use ($row, $cols) {
                $idx = $cols[$key];
                return ($idx !== false && isset($row[$idx])) ? trim($row[$idx]) : '';
            };

            $email = $get('email');
            if (empty($email)) {
                $failedList[] = ['name' => $get('name') ?: $get('first_name') ?: '-', 'email' => '-', 'reason' => __('Email is required.')];
                continue;
            }

            $name = $get('name');
            $firstName = $get('first_name');
            $lastName = $get('last_name');
            if (empty($name) && (empty($firstName) || empty($lastName))) {
                $failedList[] = ['name' => $name ?: $firstName ?: '-', 'email' => $email, 'reason' => __('Name (ชื่อ+นามสกุล or ชื่อเต็ม) is required.')];
                continue;
            }
            $displayName = $name ?: buildGuardFullName($get('name_prefix'), $firstName, $get('middle_name'), $lastName);

            $existingUser = User::where('email', $email)->where('parent_id', $parentId)->where('type', 'security guard')->first();

            if ($existingUser) {
                if (!$updateExisting) {
                    $failedList[] = ['name' => $displayName, 'email' => $email, 'reason' => __('Email already exists.')];
                    continue;
                }
                $user = $existingUser;
                $user->name = $displayName;
                $user->phone_number = normalizePhoneNumber($get('phone')) ?: '-';
                $user->email_verified_at = $user->email_verified_at ?? now();
                $user->save();

                $guardDetail = Guard::where('user_id', $user->id)->first();
                if (!$guardDetail) {
                    $guardDetail = new Guard();
                    $guardDetail->user_id = $user->id;
                    $guardDetail->guard_id = $this->guardNumber();
                    $guardDetail->parent_id = $parentId;
                }
                $guardDetail->guard_type = $guardType ? $guardType->id : 0;
                $guardDetail->dob = $parseDate($get('dob'));
                $guardDetail->gender = $normalizeGender($get('gender'));
                $guardDetail->height = (float) ($get('height') ?: 0);
                $guardDetail->weight = (float) ($get('weight') ?: 0);
                $guardDetail->name_prefix = $get('name_prefix') ?: null;
                $guardDetail->first_name = $firstName ?: null;
                $guardDetail->middle_name = $get('middle_name') ?: null;
                $guardDetail->last_name = $lastName ?: null;
                $guardDetail->address_no = $get('address_no') ?: null;
                $guardDetail->address_moo = $get('address_moo') ?: null;
                $guardDetail->address_soi = $get('address_soi') ?: null;
                $guardDetail->address_road = $get('address_road') ?: null;
                $guardDetail->subdistrict = $get('subdistrict') ?: $get('city') ?: null;
                $guardDetail->district = $get('district') ?: $get('state') ?: null;
                $guardDetail->province = $get('province') ?: $get('state') ?: null;
                $guardDetail->city = $get('subdistrict') ?: $get('city') ?: $get('province') ?: '-';
                $guardDetail->language = 'thai';
                $guardDetail->join_date = $parseDate($get('join_date')) ?? ($guardDetail->join_date ?? now()->format('Y-m-d'));
                $guardDetail->state = $get('district') ?: $get('state') ?: '-';
                $guardDetail->country = $get('country') ?: 'ไทย';
                $guardDetail->zip_code = $get('zip_code') ?: '-';
                $guardDetail->address = buildGuardFullAddress($get('address_no'), $get('address_moo'), $get('address_soi'), $get('address_road'), $get('subdistrict'), $get('district'), $get('province'), $get('zip_code')) ?: $get('address') ?: '-';
                $guardDetail->notes = $get('notes');
                $payVal = $get('pay_per_hour');
                $guardDetail->pay_per_hour = ($payVal !== '' && is_numeric($payVal)) ? (float) $payVal : $defaultPayPerHour;
                $otVal = $get('ot_pay_per_day');
                $guardDetail->ot_pay_per_day = ($otVal !== '' && is_numeric($otVal)) ? (float) $otVal : 0;
                $guardDetail->bank_name = $get('bank_name') ?: null;
                $guardDetail->bank_account_number = normalizeBankAccountNumber($get('bank_account_number'));
                $guardDetail->bank_account_holder = $get('bank_account_holder') ?: null;
                $guardDetail->tax_id = normalizeTaxId($get('tax_id'));
                [$guardDetail->deduct_social_security, $guardDetail->deduct_withholding_tax] = $this->guardImportResolveDeductionFlags(
                    $deductionColumnPresent ? $get('deduction_mode') : '',
                    $deductionDefaultBatch,
                    $deductionColumnPresent
                );
                $guardDetail->save();
                $updatedList[] = ['name' => $displayName, 'email' => $email];
                continue;
            }

            if ($totalGuard >= $subscription->guard_limit && $subscription->guard_limit != 0) {
                $failedList[] = ['name' => $displayName, 'email' => $email, 'reason' => __('Your guard limit is over, please upgrade your subscription.')];
                break;
            }

            $gender = $normalizeGender($get('gender'));

            $user = new User();
            $user->name = $displayName;
            $user->email = $email;
            $user->phone_number = normalizePhoneNumber($get('phone')) ?: '-';
            $user->password = \Hash::make(123456);
            $user->type = $userRole->name;
            $user->profile = 'avatar.jpg';
            $user->lang = 'thai';
            $user->parent_id = $parentId;
            $user->email_verified_at = now();
            $user->save();
            $user->assignRole($userRole);

            $guardDetail = new Guard();
            $guardDetail->user_id = $user->id;
            $guardDetail->guard_id = $this->guardNumber();
            $guardDetail->guard_type = $guardType ? $guardType->id : 0;
            $guardDetail->dob = $parseDate($get('dob'));
            $guardDetail->gender = $gender;
            $guardDetail->height = (float) ($get('height') ?: 0);
            $guardDetail->weight = (float) ($get('weight') ?: 0);
            $guardDetail->name_prefix = $get('name_prefix') ?: null;
            $guardDetail->first_name = $firstName ?: null;
            $guardDetail->middle_name = $get('middle_name') ?: null;
            $guardDetail->last_name = $lastName ?: null;
            $guardDetail->address_no = $get('address_no') ?: null;
            $guardDetail->address_moo = $get('address_moo') ?: null;
            $guardDetail->address_soi = $get('address_soi') ?: null;
            $guardDetail->address_road = $get('address_road') ?: null;
            $guardDetail->subdistrict = $get('subdistrict') ?: $get('city') ?: null;
            $guardDetail->district = $get('district') ?: $get('state') ?: null;
            $guardDetail->province = $get('province') ?: $get('state') ?: null;
            $guardDetail->city = $get('subdistrict') ?: $get('city') ?: $get('province') ?: '-';
            $guardDetail->language = 'thai';
            $guardDetail->join_date = $parseDate($get('join_date')) ?? now()->format('Y-m-d');
            $guardDetail->state = $get('district') ?: $get('state') ?: '-';
            $guardDetail->country = $get('country') ?: 'ไทย';
            $guardDetail->zip_code = $get('zip_code') ?: '-';
            $guardDetail->address = buildGuardFullAddress($get('address_no'), $get('address_moo'), $get('address_soi'), $get('address_road'), $get('subdistrict'), $get('district'), $get('province'), $get('zip_code')) ?: $get('address') ?: '-';
            $guardDetail->notes = $get('notes');
            $payVal = $get('pay_per_hour');
            $guardDetail->pay_per_hour = ($payVal !== '' && is_numeric($payVal)) ? (float) $payVal : $defaultPayPerHour;
            $otVal = $get('ot_pay_per_day');
            $guardDetail->ot_pay_per_day = ($otVal !== '' && is_numeric($otVal)) ? (float) $otVal : 0;
            $guardDetail->bank_name = $get('bank_name') ?: null;
            $guardDetail->bank_account_number = normalizeBankAccountNumber($get('bank_account_number'));
            $guardDetail->bank_account_holder = $get('bank_account_holder') ?: null;
            $guardDetail->tax_id = normalizeTaxId($get('tax_id'));
            [$guardDetail->deduct_social_security, $guardDetail->deduct_withholding_tax] = $this->guardImportResolveDeductionFlags(
                $deductionColumnPresent ? $get('deduction_mode') : '',
                $deductionDefaultBatch,
                $deductionColumnPresent
            );
            $guardDetail->parent_id = $parentId;
            $guardDetail->save();

            $contractModel = new Contract();
            $contractModel->user_id = $user->id;
            $contractModel->contract = $contract;
            $contractModel->parent_id = $parentId;
            $contractModel->save();

            $createdList[] = ['name' => $displayName, 'email' => $email];
            $totalGuard++;
        }

        $passedList = array_merge($createdList, $updatedList);
        return redirect()->route('guard.index')->with('guard_import_result', [
            'passed_count' => count($passedList),
            'created_count' => count($createdList),
            'updated_count' => count($updatedList),
            'failed_count' => count($failedList),
            'passed_list' => $passedList,
            'created_list' => $createdList,
            'updated_list' => $updatedList,
            'failed_list' => $failedList,
        ]);
    }

    public function trainingCreate($id)
    {
        $trainingStatus = Guard::$trainingStatus;
        return view('guard.training_create', compact('id', 'trainingStatus'));
    }

    public function trainingStore(Request $request, $id)
    {
        if (\Auth::user()->can('create guard training')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'title' => 'required',
                    'start_date' => 'required',
                    'end_date' => 'required',
                    'status' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first());
            }
            $training = new GuardTraining();
            $training->title = $request->title;
            $training->user_id = $id;
            $training->start_date = $request->start_date;
            $training->end_date = $request->end_date;
            $training->status = $request->status;
            $training->save();

            $module = 'training_create';
            $notification = Notification::where('parent_id', parentId())->where('module', $module)->first();
            $setting = settings();
            $errorMessage = '';
            if (!empty($notification)) {
                $notificationResponse = MessageReplace($notification, $training->id);
                $datas = [
                    'subject' => $notificationResponse['subject'],
                    'message' => $notificationResponse['message'],
                    'module'  => $module,
                    'logo'    => $setting['company_logo'],
                ];

                if ($notification->enabled_email == 1) {
                    $to = $training->users->email;
                    $response = commonEmailSend($to, $datas);
                    if ($response['status'] == 'error') {
                        $errorMessage = $response['message'];
                    }
                }

                if ($notification->enabled_sms == 1 && !empty($training->users->phone_number)) {
                    $twilio_sid = getSettingsValByName('twilio_sid');
                    if (!empty($twilio_sid)) {
                        send_twilio_msg($training->users->phone_number, $notificationResponse['sms_message']);
                    }
                }
            }

            $errorMessage = !empty($errorMessage) ? $errorMessage : '';
            return redirect()->back()->with('success', __('Guard training successfully created.') . '</br>' . $errorMessage);
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function trainingDestroy($id, $tid)
    {
        if (\Auth::user()->can('delete guard training')) {
            $training = GuardTraining::find($tid);
            $training->delete();
            return redirect()->back()->with('success', __('Guard training successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }

    public function armsCreate($id)
    {
        return view('guard.arms_create', compact('id'));
    }

    public function armsStore(Request $request, $id)
    {
        if (\Auth::user()->can('create guard arms')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'title' => 'required',
                    'start_date' => 'required',
                    'end_date' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first());
            }
            $arms = new GuardArms();
            $arms->title = $request->title;
            $arms->user_id = $id;
            $arms->start_date = $request->start_date;
            $arms->end_date = $request->end_date;
            $arms->save();
            return redirect()->back()->with('success', __('Guard arms successfully created.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function armsDestroy($id, $tid)
    {
        if (\Auth::user()->can('delete guard arms')) {
            $arms = GuardArms::find($tid);
            $arms->delete();
            return redirect()->back()->with('success', __('Guard arms successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }

    public function availabilityCreate($id)
    {
        $days = Guard::$days;
        $guard = Guard::where('user_id', $id)->first();
        $availability = $guard->availabilities();

        return view('guard.availability_create', compact('id', 'days', 'availability'));
    }
    public function availabilityStore(Request $request, $id, ReplacementGuardAvailabilityService $replacementGuardAvailabilityService)
    {

        if (\Auth::user()->can('create guard availability')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'days.*' => 'required',
                    'start_time.*' => 'required',
                    'end_time.*' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $normalized = $replacementGuardAvailabilityService->normalizeWeeklyAvailabilityFromForm($request->availability ?? []);
            $conflictMessage = $replacementGuardAvailabilityService->getWeeklyAvailabilityConflictMessage(parentId(), (int) $id, $normalized);
            if ($conflictMessage !== null) {
                return redirect()->back()->with('error', $conflictMessage);
            }
            $guard = Guard::where('user_id', $id)->first();
            $guard->availability = json_encode($request->availability, true);
            $guard->save();
            return redirect()->back()->with('success', __('Guard availability successfully created.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    /**
     * @param  array{0: bool, 1: bool}  $batchFlags  used when column missing or cell empty (no deductions)
     * @return array{0: bool, 1: bool}
     */
    private function guardImportResolveDeductionFlags(string $cellValue, array $batchFlags, bool $columnPresent): array
    {
        if (!$columnPresent) {
            return $batchFlags;
        }
        $v = trim($cellValue);
        if ($v === '') {
            return $batchFlags;
        }
        $lower = strtolower($v);
        if ($v === 'หักทั้งคู่' || $lower === 'both') {
            return [true, true];
        }
        if ($v === 'ไม่หัก' || $lower === 'none') {
            return [false, false];
        }
        if ($v === 'หักประกันสังคม' || $lower === 'social') {
            return [true, false];
        }
        if ($v === 'หักภาษีหัก ณ ที่จ่าย' || $lower === 'tax' || $lower === 'withholding') {
            return [false, true];
        }

        return $batchFlags;
    }
}

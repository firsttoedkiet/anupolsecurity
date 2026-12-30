<?php

namespace App\Http\Controllers;

use App\Exports\UserImportTemplateExport;
use App\Models\LoggedHistory;
use App\Models\UsageHistory;
use App\Models\Notification;
use App\Models\PackageTransaction;
use App\Models\Subscription;
use App\Models\User;
use App\Services\UserBankAccountInputService;
use App\Services\UserDeletionAssignmentService;
use App\Services\UserExportService;
use App\Services\UserImportService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private const HIDDEN_ON_CREATE = ['client', 'security guard'];
    private const HIDDEN_ON_EDIT = ['tenant', 'maintainer'];

    /**
     * บทบาทที่เลือกให้ผู้ใช้ได้: เฉพาะของบริษัทนี้ ใช้ชุดเดียวกันทั้งรายการในฟอร์มและตอนบันทึก
     *
     * @param  list<string>  $hiddenNames
     */
    private function assignableRoles(array $hiddenNames): Collection
    {
        return Role::where('parent_id', parentId())->whereNotIn('name', $hiddenNames)->get();
    }

    public function index(Request $request)
    {
        if (\Auth::user()->can('manage user')) {
            // TOR SYS-06: ค้น/เรียง server-side ทั้งตาราง (name/email/phone, sort whitelist)
            $sortable = ['name', 'email', 'type', 'is_active', 'created_at', 'id'];
            $searchable = ['name' => true, 'email' => true, 'phone_number' => true];

            if (\Auth::user()->type == 'super admin') {
                $users = applyListSearchSort(
                    User::where('parent_id', parentId())->where('type', 'owner'),
                    $request, $searchable, $sortable, 'id'
                )->paginate(datatableListPerPage())->withQueryString();

                return view('user.index', compact('users'));
            } else {
                $users = applyListSearchSort(
                    User::where('parent_id', '=', parentId())->whereNotIn('type', ['client', 'security guard'])->with('roles'),
                    $request, $searchable, $sortable, 'id'
                )->paginate(datatableListPerPage())->withQueryString();

                return view('user.index', compact('users'));
            }
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    /**
     * ส่งออกรายการผู้ใช้/ลูกค้าเป็น Excel (รูปแบบคอลัมน์สอดคล้องเทมเพลตนำเข้า — ไม่รวมรหัสผ่าน)
     */
    public function exportExcel(UserExportService $userExportService)
    {
        if (!\Auth::user()->can('manage user')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $export = $userExportService->createUserListExport(parentId(), \Auth::user()->type === 'super admin');
        $prefix = \Auth::user()->type === 'super admin' ? 'customers_export_' : 'users_export_';
        $filename = $prefix . date('Y-m-d_His') . '.xlsx';

        return Excel::download($export, $filename, \Maatwebsite\Excel\Excel::XLSX);
    }

    public function create()
    {
        $userRoles = $this->assignableRoles(self::HIDDEN_ON_CREATE)->pluck('name', 'id');
        return view('user.create', compact('userRoles'));
    }


    public function store(Request $request, UserBankAccountInputService $bankInput)
    {
        if (\Auth::user()->can('create user')) {
            if (\Auth::user()->type == 'super admin') {
                $validator = \Validator::make(
                    $request->all(),
                    [
                        'name' => 'required',
                        'email' => 'required|email|unique:users',
                        'password' => 'required|min:8',
                        'bank_account_number' => 'nullable|string|max:32',
                        'bank_account_holder' => 'nullable|string|max:191',
                    ]
                );
                if ($validator->fails()) {
                    $messages = $validator->getMessageBag();

                    return redirect()->back()->with('error', $messages->first());
                }

                $user = new User();
                $user->name = $request->name;
                $user->email = $request->email;
                $user->password = \Hash::make($request->password);
                $user->phone_number = $request->phone_number;
                $bank = $bankInput->normalize($request->input('bank_account_number'), $request->input('bank_account_holder'));
                $user->bank_account_number = $bank['bank_account_number'];
                $user->bank_account_holder = $bank['bank_account_holder'];
                $user->type = 'owner';
                $user->lang = 'english';
                $user->subscription = 1;
                $user->parent_id = parentId();
                $user->email_verified_at = now();
                $user->is_active = $request->boolean('is_active') ? 1 : 0;
                $user->deduct_social_security = $request->boolean('deduct_social_security');
                $user->deduct_withholding_tax = $request->boolean('deduct_withholding_tax');
                $user->save();
                $userRole = Role::where('name', 'owner')->first() ?? Role::create(['name' => 'owner']);
                $user->assignRole($userRole);
                defaultClientCreate($user->id);
                defaultGuardCreate($user->id);
                defaultTemplate($user->id);

                $module = 'owner_create';
                $setting = settings();
                $errorMessage = '';
                if (!empty($user)) {
                    $data['subject'] = 'New User Created';
                    $data['module'] = $module;
                    $data['password'] = $request->password;
                    $data['name'] = $request->name;
                    $data['email'] = $request->email;
                    $data['url'] = env('APP_URL');
                    $data['logo'] = $setting['company_logo'];
                    $to = $user->email;
                    $response = commonEmailSend($to, $data);
                    if ($response['status'] == 'error') {
                        $errorMessage = $response['message'];
                    }
                }
                return redirect()->route('users.index')->with('success', __('User successfully created.') . $errorMessage);
            } else {

                $validator = \Validator::make(
                    $request->all(),
                    [
                        'name' => 'required',
                        'email' => 'required|email|unique:users',
                        'password' => 'required|min:8',
                        'role' => 'required',
                        'bank_account_number' => 'nullable|string|max:32',
                        'bank_account_holder' => 'nullable|string|max:191',
                    ],
                    ['role.required' => __('Please select a role.')]
                );
                if ($validator->fails()) {
                    $messages = $validator->getMessageBag();

                    return redirect()->back()->with('error', $messages->first());
                }

                $pricing_feature_settings = getSettingsValByIdName(1, 'pricing_feature');
                if ($pricing_feature_settings == 'on') {
                    $ids = parentId();
                    $authUser = \App\Models\User::find($ids);
                    $totalUser = $authUser->totalUser();
                    $subscription = Subscription::find($authUser->subscription);
                    if ($totalUser >= $subscription->user_limit && $subscription->user_limit != 0) {
                        return redirect()->back()->with('error', __('Your user limit is over, please upgrade your subscription.'));
                    }
                }
                $userRole = $this->assignableRoles(self::HIDDEN_ON_CREATE)->find($request->role);
                if (! $userRole) {
                    return redirect()->back()->with('error', __('Invalid or unknown role.'));
                }
                $user = new User();
                $user->name = $request->name;
                $user->email = $request->email;
                $user->phone_number = $request->phone_number;
                $bank = $bankInput->normalize($request->input('bank_account_number'), $request->input('bank_account_holder'));
                $user->bank_account_number = $bank['bank_account_number'];
                $user->bank_account_holder = $bank['bank_account_holder'];
                $user->password = \Hash::make($request->password);
                $user->type = $userRole->name;
                $user->email_verified_at = now();
                $user->profile = 'avatar.jpg';
                $user->lang = 'english';
                $user->parent_id = parentId();
                $user->is_active = $request->boolean('is_active') ? 1 : 0;
                $user->deduct_social_security = $request->boolean('deduct_social_security');
                $user->deduct_withholding_tax = $request->boolean('deduct_withholding_tax');
                $user->save();
                $user->assignRole($userRole);

                $module = 'user_create';
                $notification = Notification::where('parent_id', parentId())->where('module', $module)->first();
                $notification->password = $request->password;
                $setting = settings();
                $errorMessage = '';
                if (!empty($notification)) {

                    $notificationResponse = MessageReplace($notification, $user->id);
                    $data['subject'] = $notificationResponse['subject'];
                    $data['message'] = $notificationResponse['message'];
                    $data['module'] = $module;
                    $data['password'] = $request->password;
                    $data['logo'] = $setting['company_logo'];
                    $to = $user->email;
                    if ($notification->enabled_email == 1) {
                        $response = commonEmailSend($to, $data);
                        if ($response['status'] == 'error') {
                            $errorMessage = $response['message'];
                        }
                    }
                    if ($notification->enabled_sms == 1 && !empty($request->phone_number)) {
                        $twilio_sid = getSettingsValByName('twilio_sid');
                        if (!empty($twilio_sid)) {
                            send_twilio_msg($request->phone_number, $notificationResponse['sms_message']);
                        }
                    }
                }

                return redirect()->route('users.index')->with('success', __('User successfully created.') . '</br>' . $errorMessage);
            }
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function show($id)
    {
        if (! \Auth::user()->can('show user') && ! \Auth::user()->can('manage user')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        } else {
            $settings = settings();
            $id = decrypt($id);
            $user = User::inCurrentCompany()->findOrFail($id);
            $transactions = PackageTransaction::with(['users', 'subscriptions'])
                ->where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->paginate(datatableListPerPage(), ['*'], 'transactions_page')
                ->withQueryString();
            $subscriptions = Subscription::get();

            return view('user.show', compact('user', 'transactions', 'settings', 'subscriptions'));
        }
    }


    public function edit($id)
    {
        if (! \Auth::user()->can('edit user')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = decrypt($id);
        $user = User::inCurrentCompany()->findOrFail($id);
        $userRoles = $this->assignableRoles(self::HIDDEN_ON_EDIT)->pluck('name', 'id');


        return view('user.edit', compact('user', 'userRoles'));
    }


    public function update(Request $request, $id, UserBankAccountInputService $bankInput)
    {
        $id = decrypt($id);
        if (\Auth::user()->can('edit user')) {
            if (\Auth::user()->type == 'super admin') {
                $user = User::findOrFail($id);

                $validator = \Validator::make(
                    $request->all(),
                    [
                        'name' => 'required',
                        'email' => 'required|email|unique:users,email,' . $id,
                        'bank_account_number' => 'nullable|string|max:32',
                        'bank_account_holder' => 'nullable|string|max:191',
                    ]
                );
                if ($validator->fails()) {
                    $messages = $validator->getMessageBag();

                    return redirect()->back()->with('error', $messages->first());
                }

                $bank = $bankInput->normalize($request->input('bank_account_number'), $request->input('bank_account_holder'));
                $userData = array_merge(
                    $request->only(['name', 'email', 'phone_number']),
                    $bank
                );
                $userData['is_active'] = $request->boolean('is_active') ? 1 : 0;
                $userData['deduct_social_security'] = $request->boolean('deduct_social_security');
                $userData['deduct_withholding_tax'] = $request->boolean('deduct_withholding_tax');
                $user->fill($userData)->save();
                if (empty($userData['is_active'])) {
                    $user->tokens()->delete(); // ตัดสิทธิ์ token ทันทีเมื่อระงับบัญชี (TOR SYS-02)
                }

                return redirect()->route('users.index')->with('success', 'User successfully updated.');
            } else {
                $user = User::inCurrentCompany()->findOrFail($id);

                $validator = \Validator::make(
                    $request->all(),
                    [
                        'name' => 'required',
                        'email' => 'required|email|unique:users,email,' . $id,
                        'role' => 'required',
                        'bank_account_number' => 'nullable|string|max:32',
                        'bank_account_holder' => 'nullable|string|max:191',
                    ],
                    ['role.required' => __('Please select a role.')]
                );
                if ($validator->fails()) {
                    $messages = $validator->getMessageBag();

                    return redirect()->back()->with('error', $messages->first());
                }

                $userRole = $this->assignableRoles(self::HIDDEN_ON_EDIT)->find($request->role);
                if (! $userRole) {
                    return redirect()->back()->with('error', __('Invalid or unknown role.'));
                }
                $user->name = $request->name;
                $user->email = $request->email;
                $user->phone_number = $request->phone_number;
                $bank = $bankInput->normalize($request->input('bank_account_number'), $request->input('bank_account_holder'));
                $user->bank_account_number = $bank['bank_account_number'];
                $user->bank_account_holder = $bank['bank_account_holder'];
                $user->type = $userRole->name;
                $user->is_active = $request->boolean('is_active') ? 1 : 0;
                $user->deduct_social_security = $request->boolean('deduct_social_security');
                $user->deduct_withholding_tax = $request->boolean('deduct_withholding_tax');
                $user->save();
                if ((int) $user->is_active === 0) {
                    $user->tokens()->delete(); // ตัดสิทธิ์ token ทันทีเมื่อระงับบัญชี (TOR SYS-02)
                }
                $user->roles()->sync($userRole);
                return redirect()->route('users.index')->with('success', 'User successfully updated.');
            }
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function destroy($id, UserDeletionAssignmentService $userDeletionAssignmentService)
    {

        if (\Auth::user()->can('delete user')) {
            $id = decrypt($id);
            $user = User::find($id);
            if (!$user) {
                return redirect()->back()->with('error', __('User not found.'));
            }
            $blockReason = $userDeletionAssignmentService->getDeleteBlockReasonIfAny(parentId(), $user);
            if ($blockReason !== null) {
                return redirect()->back()->with('error', $blockReason);
            }
            $user->tokens()->delete();
            $user->delete();

            return redirect()->route('users.index')->with('success', __('User successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }

    public function importTemplate()
    {
        if (!\Auth::user()->can('create user') || \Auth::user()->type === 'super admin') {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $roleNames = Role::where('parent_id', parentId())
            ->whereNotIn('name', ['client', 'security guard', 'tenant', 'maintainer'])
            ->orderBy('name')
            ->pluck('name')
            ->values()
            ->all();

        return Excel::download(
            new UserImportTemplateExport($roleNames),
            'user_import_template.xlsx',
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function import(Request $request, UserImportService $userImportService)
    {
        if (!\Auth::user()->can('create user') || \Auth::user()->type === 'super admin') {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $request->validate([
            'import_file' => 'required|file|mimes:csv,txt,xlsx,xls|max:' . fileMaxKb('upload'),
        ]);

        $result = $userImportService->import($request->file('import_file'), parentId());

        if (!empty($result['failed_list']) && $result['created_count'] === 0 && count($result['failed_list']) === 1 && ($result['failed_list'][0]['row'] ?? 1) === 0) {
            return redirect()->back()->with('error', $result['failed_list'][0]['reason']);
        }

        $msg = __('Users imported successfully.') . ' ' . __('Created') . ': ' . $result['created_count'];
        if ($result['failed_count'] > 0) {
            $msg .= ' — ' . __('Failed') . ': ' . $result['failed_count'];
        }

        return redirect()->route('users.index')
            ->with('success', $msg)
            ->with('user_import_result', $result);
    }

    public function loggedHistory(Request $request)
    {
        $user = \Auth::user();

        if ($user->type === 'super admin') {
            $query = UsageHistory::with('user')->orderByDesc('id');
            $query = $this->applyUsageHistoryFilters($query, $request);

            $histories = $query->paginate(datatableListPerPage())->withQueryString();
            $actionOptions = $this->usageHistoryActionOptions();
            $moduleOptions = $this->usageHistoryModuleOptions();

            return view('usage_history.index', compact('histories', 'actionOptions', 'moduleOptions'));
        }

        $ids = parentId();
        $authUser = \App\Models\User::find($ids);
        $subscription = \App\Models\Subscription::find($authUser?->subscription);
        // กฎเดียวกับเมนู: ปิดระบบแพ็กเกจอยู่ถือว่าใช้ได้ทุกบริษัท
        $included = getSettingsValByIdName(1, 'pricing_feature') == 'off' || $subscription?->enabled_logged_history == 1;

        if ($user->can('manage logged history') && $included) {
            $query = LoggedHistory::with('user')->where('parent_id', parentId())->orderByDesc('id');
            $query = $this->applyLoggedHistoryFilters($query, $request);

            $histories = $query->paginate(datatableListPerPage())->withQueryString();

            return view('logged_history.index', compact('histories'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    protected function applyUsageHistoryFilters($query, Request $request)
    {
        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', '%'.$search.'%')
                    ->orWhere('ip', 'like', '%'.$search.'%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%');
                    });
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }

        return $query;
    }

    protected function applyLoggedHistoryFilters($query, Request $request)
    {
        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('ip', 'like', '%'.$search.'%')
                    ->orWhere('details', 'like', '%'.$search.'%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%');
                    });
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }

        return $query;
    }

    protected function usageHistoryActionOptions(): array
    {
        return [
            'open_menu',
            'view',
            'create_form',
            'edit_form',
            'create',
            'edit',
            'delete',
            'export',
            'download',
            'import',
            'search',
            'login',
            'logout',
            'other',
        ];
    }

    protected function usageHistoryModuleOptions()
    {
        return UsageHistory::query()
            ->whereNotNull('module')
            ->where('module', '!=', '')
            ->distinct()
            ->orderBy('module')
            ->pluck('module');
    }

    public function loggedHistoryDestroy($id)
    {
        $user = \Auth::user();
        $id = decrypt($id);

        // TOR SYS-07: audit log ต้องไม่ลบได้ผ่านหน้าจอ (immutable) — เปิดเฉพาะ env เป็น case-by-case
        if (! filter_var(env('AUDIT_LOG_DELETION', false), FILTER_VALIDATE_BOOLEAN)) {
            \Log::warning('Blocked audit-log delete attempt', [
                'by_user' => $user->id, 'target' => $id, 'bulk' => false,
            ]);
            return redirect()->back()->with('error', __('Audit history cannot be deleted. Use export for retention.'));
        }

        if ($user->type === 'super admin') {
            $history = UsageHistory::find($id);
            $successMessage = __('Usage history successfully hidden.');
        } elseif ($user->can('delete logged history')) {
            $history = LoggedHistory::where('parent_id', parentId())->find($id);
            $successMessage = __('Logged history successfully hidden.');
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if (!$history) {
            return redirect()->back()->with('error', __('Record not found.'));
        }

        $history->delete();

        return redirect()->back()->with('success', $successMessage);
    }

    public function loggedHistoryBulkDestroy(Request $request)
    {
        $user = \Auth::user();

        // TOR SYS-07: ห้ามลบ audit log ถอนเป็นชุด — ดูหมายเหตุใน loggedHistoryDestroy
        if (! filter_var(env('AUDIT_LOG_DELETION', false), FILTER_VALIDATE_BOOLEAN)) {
            \Log::warning('Blocked audit-log bulk delete attempt', [
                'by_user' => $user->id, 'count' => count((array) $request->input('ids', [])),
            ]);
            return redirect()->back()->with('error', __('Audit history cannot be deleted. Use export for retention.'));
        }

        $isSuperAdmin = $user->type === 'super admin';
        $canDelete = $isSuperAdmin || $user->can('delete logged history');

        if (! $canDelete) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'string'],
        ]);

        $hidden = 0;
        foreach ($validated['ids'] as $encId) {
            try {
                $id = decrypt($encId);
            } catch (\Throwable) {
                continue;
            }

            $history = $isSuperAdmin
                ? UsageHistory::find($id)
                : LoggedHistory::where('parent_id', parentId())->find($id);

            if ($history) {
                $history->delete();
                $hidden++;
            }
        }

        if ($hidden === 0) {
            return redirect()->back()->with('error', __('Logged history bulk none deleted.'));
        }

        $message = $isSuperAdmin
            ? __('Usage history bulk hidden.', ['count' => $hidden])
            : __('Logged history bulk hidden.', ['count' => $hidden]);

        return redirect()->back()->with('success', $message);
    }
}

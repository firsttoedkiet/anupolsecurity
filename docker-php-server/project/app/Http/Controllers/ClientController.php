<?php

namespace App\Http\Controllers;

use App\Exports\ClientImportTemplateExport;
use App\Http\Requests\ClientIndexRequest;
use App\Models\Client;
use App\Services\ClientExportService;
use App\Services\ClientImportService;
use App\Services\ClientListService;
use App\Services\ClientMapPinsService;
use App\Models\ClientLocation;
use App\Models\Contract;
use App\Models\ContractUser;
use App\Models\CreditNoteTaxInvoice;
use App\Models\InvoiceNew;
use App\Models\InvoicePayment;
use App\Models\Notification;
use App\Models\ParameterZone;
use App\Models\Receipt;
use App\Models\SecurityEmploymentContract;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WageRateAgreement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

class ClientController extends Controller
{
    public function __construct(
        private ClientImportService $clientImportService,
        private ClientExportService $clientExportService,
        private ClientMapPinsService $clientMapPinsService,
        private ClientListService $clientListService
    ) {
    }

    public function index(ClientIndexRequest $request)
    {
        $user = \Auth::user();
        $canManageClient = $user->can('manage client');
        $canManageLeads = $user->can('manage website quote request');

        if (!$canManageClient && !$canManageLeads) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $filters = $request->validated();

        $requestedTab = (string) ($filters['tab'] ?? '');
        if ($canManageClient && $canManageLeads) {
            $activeTab = in_array($requestedTab, ['all', 'leads', 'current'], true) ? $requestedTab : 'all';
        } elseif ($canManageClient) {
            $activeTab = 'current';
        } else {
            $activeTab = 'leads';
        }

        $clients = null;
        $totalClientsCount = 0;
        $parameterZones = collect();
        $contractStatuses = Client::$contract_status;

        if ($canManageClient) {
            $clients = $this->clientListService->getPaginatedForIndex($parentId, $filters);
            $totalClientsCount = User::where('parent_id', $parentId)->where('type', 'client')->count();
            $parameterZones = ParameterZone::where('parent_id', $parentId)->orderBy('name')->get(['id', 'name']);
        }

        $pipelineData = [
            'leads' => collect(),
            'statusFilter' => '',
            'channelFilter' => '',
            'leadSearch' => '',
            'statusOptions' => [],
            'stageOptions' => [],
            'channelOptions' => [],
            'statusCounts' => [],
            'totalLeads' => 0,
            'openCount' => 0,
            'wonCount' => 0,
            'lostCount' => 0,
            'winRate' => 0.0,
            'staleDays' => marketingStaleDealDays(),
            'staleCount' => 0,
            'billingByLeadId' => [],
        ];

        if ($canManageLeads) {
            $pipelineData = app(\App\Http\Controllers\Marketing\MarketingPipelineController::class)
                ->buildPipelineIndexData($request);
        }

        // CMK-24: รวมรายการลูกค้าทั้งหมด (ลูกค้าปัจจุบัน + ลูกค้าเป้าหมาย) สำหรับแท็บ "ลูกค้าทั้งหมด"
        $allSearch = trim((string) $request->query('all_search', ''));
        $allType = trim((string) $request->query('all_type', ''));
        $unifiedCustomers = collect();

        if ($canManageClient && $canManageLeads) {
            $contractStatusLabels = [
                'Pending' => __('รอดำเนินการ'),
                'Runing' => __('กำลังดำเนินการ'),
                'Running' => __('กำลังดำเนินการ'),
                'Completed' => __('สิ้นสุดสัญญา'),
            ];

            if ($allType === '' || $allType === 'current') {
                $clientUsers = User::where('parent_id', $parentId)
                    ->where('type', 'client')
                    ->with(['clients.parameterZone'])
                    ->when($allSearch !== '', function ($q) use ($allSearch): void {
                        $q->where(function ($sub) use ($allSearch): void {
                            $sub->where('name', 'like', '%' . $allSearch . '%')
                                ->orWhere('email', 'like', '%' . $allSearch . '%')
                                ->orWhere('phone_number', 'like', '%' . $allSearch . '%');
                        });
                    })
                    ->orderByDesc('id')
                    ->limit(300)
                    ->get();

                foreach ($clientUsers as $cu) {
                    $cStatus = $cu->clients?->contract_status ?? '-';
                    $cBadge = match ($cStatus) {
                        'Runing', 'Running' => 'success',
                        'Pending' => 'info',
                        'Completed' => 'danger',
                        default => 'secondary',
                    };
                    $unifiedCustomers->push([
                        'customer_type' => 'current',
                        'name' => (string) ($cu->name ?? '-'),
                        'code' => !empty($cu->clients) ? clientPrefix() . $cu->clients->client_id : ('#' . $cu->id),
                        'contact' => (string) ($cu->clients?->contact_person ?: ($cu->email ?: '-')),
                        'phone' => (string) ($cu->phone_number ?: ($cu->clients?->contact_phone ?: '-')),
                        'channel_or_zone' => (string) ($cu->clients?->parameterZone?->name ?? '-'),
                        'status_label' => $contractStatusLabels[$cStatus] ?? $cStatus,
                        'status_badge' => $cBadge,
                        'created_at' => $cu->created_at,
                        'view_url' => route('client.show', Crypt::encrypt($cu->id)),
                        'edit_url' => $user->can('edit client') ? route('client.edit', Crypt::encrypt($cu->id)) : null,
                    ]);
                }
            }

            if ($allType === '' || $allType === 'lead') {
                $leadQuery = \App\Models\WebsiteQuoteRequest::query()->orderByDesc('id')->limit(300);
                if ($allSearch !== '') {
                    $leadQuery->where(function ($q) use ($allSearch): void {
                        $q->where('company_name', 'like', '%' . $allSearch . '%')
                            ->orWhere('name', 'like', '%' . $allSearch . '%')
                            ->orWhere('phone', 'like', '%' . $allSearch . '%')
                            ->orWhere('subject', 'like', '%' . $allSearch . '%');
                    });
                }
                foreach ($leadQuery->get() as $lead) {
                    $stVal = $lead->status ?? 'new';
                    $stBadge = match ($stVal) {
                        'won' => 'success',
                        'lost' => 'danger',
                        'negotiating' => 'warning',
                        'quoted' => 'info',
                        'contacted' => 'primary',
                        default => 'secondary',
                    };
                    $chKey = $lead->lead_channel ?? 'website';
                    $unifiedCustomers->push([
                        'customer_type' => 'lead',
                        'name' => (string) ($lead->company_name ?: $lead->name ?: '-'),
                        'code' => 'LD-' . str_pad((string) $lead->id, 4, '0', STR_PAD_LEFT),
                        'contact' => (string) ($lead->name ?: '-'),
                        'phone' => (string) ($lead->phone ?: '-'),
                        'channel_or_zone' => (string) \App\Support\LeadChannelCatalog::label($chKey),
                        'status_label' => (string) __($pipelineData['statusOptions'][$stVal] ?? $stVal),
                        'status_badge' => $stBadge,
                        'created_at' => $lead->created_at,
                        'view_url' => route('marketing.pipeline.show', $lead->id),
                        'edit_url' => null,
                    ]);
                }
            }

            $unifiedCustomers = $unifiedCustomers->sortByDesc(function (array $row): int {
                return $row['created_at'] ? $row['created_at']->getTimestamp() : 0;
            })->values();
        }

        $totalAllCount = $totalClientsCount + (int) ($pipelineData['totalLeads'] ?? 0);

        return view('clients.index', array_merge(
            compact(
                'clients',
                'parameterZones',
                'contractStatuses',
                'canManageClient',
                'canManageLeads',
                'activeTab',
                'totalClientsCount',
                'totalAllCount',
                'unifiedCustomers',
                'allSearch',
                'allType'
            ),
            $pipelineData
        ));
    }

    /**
     * ส่งออกรายการลูกค้าเป็น Excel (ชีตลูกค้า + ชีตไซต์) — ใช้ชุดกรองเดียวกับหน้า index
     */
    public function exportExcel(ClientIndexRequest $request)
    {
        if (!\Auth::user()->can('manage client')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $filters = $request->validated();
        $export = $this->clientExportService->createClientListExport(parentId(), $filters);
        $filename = 'clients_export_' . date('Y-m-d_His') . '.xlsx';

        return Excel::download($export, $filename, \Maatwebsite\Excel\Excel::XLSX);
    }

    public function create()
    {
        if (\Auth::user()->can('create client')) {
            $clientNumber = $this->clientNumber();
            $contract_status = Client::$contract_status;
            $contract = getSettingsValByName('contract');
            $parameterZoneOptions = $this->parameterZoneSelectOptions();

            return view('clients.create', compact('contract_status', 'clientNumber', 'contract', 'parameterZoneOptions'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function store(Request $request)
    {
        if (\Auth::user()->can('create client')) {

            $parentId = parentId();
            $validator = \Validator::make(
                $request->all(),
                [
                    'name' => 'required',
                    'email' => 'nullable|email|unique:users,email',
                    'phone_number' => 'required',
                    'contract_end_date' => 'required',
                    'contract_start_date' => 'required',
                    'address' => 'required',
                    'contact_person' => 'nullable|string|max:255',
                    'contact_phone' => 'nullable|string|max:50',
                    'authorized_signatory_name' => 'nullable|string|max:255',
                    'authorized_signatory_title' => 'nullable|string|max:255',
                    'billing_day' => 'nullable|integer|min:1|max:31',
                    'billing_cycle' => 'nullable|string|max:30',
                    'billing_condition' => 'nullable|string',
                    'parameter_zone_id' => [
                        'nullable',
                        Rule::exists('parameter_zones', 'id')->where('parent_id', $parentId),
                    ],
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first())->withInput();
            }

            $ids = parentId();
            $authUser = \App\Models\User::find($ids);
            $totalClient = $authUser ? $authUser->totalClient() : 0;
            $subscription = $authUser ? Subscription::find($authUser->subscription) : null;
            if ($subscription && $subscription->client_limit != 0 && $totalClient >= $subscription->client_limit) {
                return redirect()->back()->with('error', __('Your client limit is over, please upgrade your subscription.'));
            }
            $userRole = Role::where('parent_id', parentId())->where('name', 'client')->first();
            if (!$userRole) {
                return redirect()->back()->with('error', __('Client role not found.'))->withInput();
            }
            $email = trim((string) $request->input('email', ''));
            $client = new User();
            $client->name = $request->name;
            $client->email = $email !== '' ? $email : null;
            $client->phone_number = $request->phone_number;
            $client->password = \Hash::make(Str::random(32));
            $client->type = $userRole->name;
            $client->profile = 'avatar.jpg';
            $client->lang = 'thai';
            $client->parent_id = parentId();
            $client->email_verified_at = $email !== '' ? now() : null;
            $client->save();
            $client->assignRole($userRole);
            if ($request->hasFile('profile')) {
                $tenantFilenameWithExt = $request->file('profile')->getClientOriginalName();
                $tenantFilename = pathinfo($tenantFilenameWithExt, PATHINFO_FILENAME);
                $tenantExtension = $request->file('profile')->getClientOriginalExtension();
                $tenantFileName = $tenantFilename . '_' . time() . '.' . $tenantExtension;

                $request->file('profile')->storeAs('upload/profile', $tenantFileName, 'public');
                $client->profile = $tenantFileName;
                $client->save();
            }

            if (!empty($client)) {
                $clientDetail = new Client();
                $clientDetail->user_id = $client->id;
                $clientDetail->client_id = $this->clientNumber();
                $clientDetail->parent_id = parentId();
                $clientDetail->address = $request->address;
                $clientDetail->tax_id = $request->tax_id;
                $this->fillMarketingClientFields($clientDetail, $request);
                $clientDetail->latitude = $this->singleLatLng($request->client_latitude);
                $clientDetail->longitude = $this->singleLatLng($request->client_longitude);
                $clientDetail->contract_start_date = $request->contract_start_date;
                $clientDetail->contract_end_date = $request->contract_end_date;
                $clientDetail->contract_status = $request->contract_status;
                $clientDetail->contract_notes = $request->contract_notes;
                $clientDetail->parameter_zone_id = $request->filled('parameter_zone_id') ? (int) $request->parameter_zone_id : null;
                $clientDetail->save();
                if (!empty($clientDetail)) {
                    foreach ($request->site_name ?? [] as $key => $value) {
                        if (trim((string) ($value ?? '')) === '') {
                            continue;
                        }
                        $clientLocation = new ClientLocation();
                        $clientLocation->client_id = $clientDetail->id;
                        $clientLocation->parent_id = parentId();
                        $clientLocation->site_name = $request->site_name[$key];
                        $clientLocation->location = $this->buildLocationString($request->address, $request->site_name[$key]);
                        $clientLocation->site_instruction = $request->site_instruction[$key];
                        $clientLocation->latitude = $request->latitude[$key] ?? null;
                        $clientLocation->longitude = $request->longitude[$key] ?? null;
                        $clientLocation->radius = isset($request->radius[$key]) && $request->radius[$key] !== '' ? (int) $request->radius[$key] : null;
                        // TOR SYS-05b: toggle เปิด/ปิดหน้างานวันนักขัตฤกษ์ (default เปิด = พฤติกรรมเดิม)
                        $clientLocation->open_on_public_holidays = (string) ($request->input('open_holiday')[$key] ?? '1') === '1';
                        $clientLocation->sub_sites = $this->buildSubSitesFromRequest($request, $key);
                        $clientLocation->save();
                    }
                }
            }

            $Contract = new Contract();
            $Contract->user_id = $client->id;
            $Contract->contract = $request->contract;
            $Contract->parent_id = parentId();
            $Contract->save();

            $module = 'client_create';
            $notification = Notification::where('parent_id', parentId())->where('module', $module)->first();
            $setting = settings();
            $errorMessage = '';
            if (!empty($notification)) {
                $notificationResponse = MessageReplace($notification, $clientDetail->id);
                $datas = [
                    'subject' => $notificationResponse['subject'],
                    'message' => $notificationResponse['message'],
                    'module'  => $module,
                    'logo'    => $setting['company_logo'],
                ];

                if ($notification->enabled_email == 1 && !empty($client->email)) {
                    $to = $client->email;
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

            // MK-03 AC1: Notify Operations & HR when a new client is created
            if (class_exists(\App\Services\Marketing\UserNotificationService::class) && Schema::hasTable('user_notifications')) {
                try {
                    $notifService = app(\App\Services\Marketing\UserNotificationService::class);
                    $actionUrl = \Illuminate\Support\Facades\Route::has('marketing.handoff.index')
                        ? route('marketing.handoff.index')
                        : route('client.index');
                    $title = __('New client created');
                    $body = __('New client :name has been created by Marketing.', ['name' => $client->name]);

                    $notifService->sendToRole(
                        (int) $parentId,
                        'Operations',
                        'new_client_created',
                        $title,
                        $body,
                        $actionUrl,
                        Client::class,
                        (int) $clientDetail->id
                    );
                    $notifService->sendToRole(
                        (int) $parentId,
                        'HR',
                        'new_client_created',
                        $title,
                        $body,
                        $actionUrl,
                        Client::class,
                        (int) $clientDetail->id
                    );
                } catch (\Throwable $e) {
                    \Log::warning('Failed to dispatch new client notifications to OP/HR', [
                        'client_id' => $clientDetail->id ?? null,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            return redirect()->route('client.index')->with('success', __('Client successfully created.') . '</br>' . $errorMessage);
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function show($ids)
    {
        if (\Auth::user()->can('show client')) {
            $id = Crypt::decrypt($ids);
            $client = User::inCurrentCompany()->with([
                'clients.parameterZone',
                'clients.location' => static function ($q): void {
                    $q->orderBy('id');
                },
            ])->findOrFail($id);
            $clientMapPins = $this->clientMapPinsService->pinsForUser($client);

            return view('clients.show', compact('client', 'clientMapPins'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function edit($ids)
    {
        if (\Auth::user()->can('edit client')) {
            $id = Crypt::decrypt($ids);
            $client = User::inCurrentCompany()->with([
                'clients.parameterZone',
                'clients.location' => static function ($q): void {
                    $q->orderBy('id');
                },
            ])->findOrFail($id);
            $contract_status = Client::$contract_status;
            $parameterZoneOptions = $this->parameterZoneSelectOptions();
            $clientMapPins = $this->clientMapPinsService->pinsForUser($client);

            return view('clients.edit', compact('client', 'contract_status', 'parameterZoneOptions', 'clientMapPins'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('create client')) {
            $id = Crypt::decrypt($id);
            $parentId = parentId();
            $client = User::inCurrentCompany()->findOrFail($id);

            $validator = \Validator::make(
                $request->all(),
                [
                    'name' => 'required',
                    'email' => 'nullable|email|unique:users,email,' . $id,
                    'phone_number' => 'required',
                    'contract_end_date' => 'required',
                    'contract_start_date' => 'required',
                    'address' => 'required',
                    'contact_person' => 'nullable|string|max:255',
                    'contact_phone' => 'nullable|string|max:50',
                    'authorized_signatory_name' => 'nullable|string|max:255',
                    'authorized_signatory_title' => 'nullable|string|max:255',
                    'billing_day' => 'nullable|integer|min:1|max:31',
                    'billing_cycle' => 'nullable|string|max:30',
                    'billing_condition' => 'nullable|string',
                    'parameter_zone_id' => [
                        'nullable',
                        Rule::exists('parameter_zones', 'id')->where('parent_id', $parentId),
                    ],
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first());
            }
            $ids = [];
            foreach ($client->clients->location as $key => $value) {
                $ids[$value->id] = $value->id;
            }
            $email = trim((string) $request->input('email', ''));
            $client->name = $request->name;
            $client->email = $email !== '' ? $email : null;
            $client->phone_number = $request->phone_number;
            $client->save();
            if ($request->hasFile('profile')) {
                $tenantFilenameWithExt = $request->file('profile')->getClientOriginalName();
                $tenantFilename = pathinfo($tenantFilenameWithExt, PATHINFO_FILENAME);
                $tenantExtension = $request->file('profile')->getClientOriginalExtension();
                $tenantFileName = $tenantFilename . '_' . time() . '.' . $tenantExtension;
                
                $request->file('profile')->storeAs('upload/profile', $tenantFileName, 'public');
                $client->profile = $tenantFileName;
                $client->save();
            }
            if (!empty($client)) {
                $clientDetail = Client::where('user_id', $client->id)->first();
                $clientDetail->address = $request->address;
                $clientDetail->tax_id = $request->tax_id;
                $this->fillMarketingClientFields($clientDetail, $request);
                $clientDetail->latitude = $this->singleLatLng($request->client_latitude);
                $clientDetail->longitude = $this->singleLatLng($request->client_longitude);
                $clientDetail->contract_start_date = $request->contract_start_date;
                $clientDetail->contract_end_date = $request->contract_end_date;
                $clientDetail->contract_status = $request->contract_status;
                $clientDetail->contract_notes = $request->contract_notes;
                $clientDetail->parameter_zone_id = $request->filled('parameter_zone_id') ? (int) $request->parameter_zone_id : null;
                $clientDetail->save();
                if (!empty($clientDetail)) {
                    foreach ($request->site_name ?? [] as $key => $value) {
                        if (trim((string) ($value ?? '')) === '') {
                            continue;
                        }
                        if (isset($request->id[$key]) && in_array($request->id[$key], $ids)) {
                            $clientLocation = ClientLocation::find($request->id[$key]);
                            $clientLocation->site_name = $request->site_name[$key];
                            $clientLocation->location = $this->buildLocationString($request->address, $request->site_name[$key]);
                            $clientLocation->site_instruction = $request->site_instruction[$key];
                            $clientLocation->latitude = $request->latitude[$key] ?? null;
                            $clientLocation->longitude = $request->longitude[$key] ?? null;
                            $clientLocation->radius = isset($request->radius[$key]) && $request->radius[$key] !== '' ? (int) $request->radius[$key] : null;
                            // ฟอร์มที่ไม่ส่งค่านี้มา = คงค่าเดิมของหน้างานไว้
                            if (isset($request->input('open_holiday')[$key])) {
                                $clientLocation->open_on_public_holidays = (string) $request->input('open_holiday')[$key] === '1';
                            }
                            $clientLocation->sub_sites = $this->buildSubSitesFromRequest($request, $key);
                            $clientLocation->save();
                            unset($ids[$request->id[$key]]);
                        } else {
                            $clientLocation = new ClientLocation();
                            $clientLocation->client_id = $clientDetail->id;
                            $clientLocation->parent_id = parentId();
                            $clientLocation->site_name = $request->site_name[$key];
                            $clientLocation->location = $this->buildLocationString($request->address, $request->site_name[$key]);
                            $clientLocation->site_instruction = $request->site_instruction[$key];
                            $clientLocation->latitude = $request->latitude[$key] ?? null;
                            $clientLocation->longitude = $request->longitude[$key] ?? null;
                            $clientLocation->radius = isset($request->radius[$key]) && $request->radius[$key] !== '' ? (int) $request->radius[$key] : null;
                            // ฟอร์มที่ไม่ส่งค่านี้มา = คงค่าเดิมของหน้างานไว้
                            if (isset($request->input('open_holiday')[$key])) {
                                $clientLocation->open_on_public_holidays = (string) $request->input('open_holiday')[$key] === '1';
                            }
                            $clientLocation->sub_sites = $this->buildSubSitesFromRequest($request, $key);
                            $clientLocation->save();
                        }
                    }

                    if (count($ids) > 0) {
                        foreach ($ids as $key => $id) {
                            if ($id) {
                                $location = ClientLocation::find($id);
                                if ($location) {
                                    $location->delete();
                                }
                            }
                        }
                    }
                }
            }
            return redirect()->route('client.index')->with('success', __('Client successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function destroy($id)
    {
        if (\Auth::user()->can('delete client')) {
            $id = Crypt::decrypt($id);
            $client = User::inCurrentCompany()->find($id);
            if (empty($client)) {
                return redirect()->back()->with('error', __('Client not found.'));
            }

            $clientDetail = Client::where('parent_id', parentId())->where('user_id', $client->id)->first();
            $clientDetailId = $clientDetail?->id;

            // ห้ามยกเลิกลูกค้าที่มีเอกสารการเงิน/สัญญาอ้างอิงอยู่ (TOR SYS-03)
            $blockingLinks = [
                'ใบวางบิล' => InvoiceNew::where('parent_id', parentId())->where('client_id', $client->id)->count(),
                'ใบเสร็จรับเงิน' => Receipt::where('parent_id', parentId())->where('client_id', $client->id)->count(),
                'ใบลดหนี้/ใบกำกับภาษี' => CreditNoteTaxInvoice::where('parent_id', parentId())->where('client_id', $client->id)->count(),
                'การชำระเงิน' => InvoicePayment::where('parent_id', parentId())->where('user_id', $client->id)->count(),
                'สัญญา' => Contract::where('parent_id', parentId())->where('user_id', $client->id)->count(),
                'สัญญาพนักงาน' => ContractUser::where('parent_id', parentId())->where('user_id', $client->id)->count(),
            ];
            if ($clientDetailId) {
                $blockingLinks['สัญญาจ้างพนักงานรักษาความปลอดภัย'] = SecurityEmploymentContract::where('parent_id', parentId())->where('client_id', $clientDetailId)->count();
                $blockingLinks['ข้อตกลงอัตราค่าจ้าง'] = WageRateAgreement::where('parent_id', parentId())->where('client_id', $clientDetailId)->count();
            }
            $blockingLinks = array_filter($blockingLinks);
            if (! empty($blockingLinks)) {
                $parts = [];
                foreach ($blockingLinks as $label => $count) {
                    $parts[] = $label . ' ' . $count . ' รายการ';
                }

                return redirect()->back()->with('error', 'ไม่สามารถยกเลิกได้ เนื่องจากมีเอกสารอ้างอิง: ' . implode(', ', $parts));
            }

            $reason = trim((string) request('reason'));
            if ($reason === '') {
                return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
            }

            try {
                if ($clientDetail) {
                    $clientDetail->void($reason, (int) \Auth::id());
                }
            } catch (\InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            // ปิดการใช้งานบัญชีและตัดสิทธิ์ token แต่ไม่ลบ users/ClientLocation
            $client->is_active = 0;
            $client->save();
            $client->tokens()->delete();

            return redirect()->route('client.index')->with('success', __('Client successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }
    public function clientNumber()
    {
        return \Illuminate\Support\Facades\DB::transaction(function () {
            $max = Client::where('parent_id', parentId())
                ->lockForUpdate()
                ->max('client_id');

            return $max === null ? 1 : ((int) $max) + 1;
        }, 3);
    }

    public function importTemplate()
    {
        if (\Auth::user()->can('create client')) {
            return Excel::download(new ClientImportTemplateExport(parentId()), 'client_import_template.xlsx', \Maatwebsite\Excel\Excel::XLSX);
        }
        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function import(Request $request)
    {
        if (!\Auth::user()->can('create client')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentIdForImport = parentId();
        $request->validate([
            'import_file' => 'required|file|mimes:csv,txt,xlsx,xls|max:' . fileMaxKb('upload'),
        ]);

        $file = $request->file('import_file');
        $path = $file->getRealPath();
        $extension = strtolower($file->getClientOriginalExtension());
        $spreadsheet = null;

        if (in_array($extension, ['xlsx', 'xls'])) {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $dataSheet = null;
            foreach ($spreadsheet->getAllSheets() as $s) {
                if ($s->getSheetState() === \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN) {
                    continue;
                }
                $firstRow = $s->rangeToArray('A1:' . $s->getHighestColumn() . '1', null, true, true, false)[0] ?? [];
                $hasName = in_array('ชื่อ', $firstRow, true) || in_array('name', $firstRow, true);
                $hasEmail = in_array('อีเมล', $firstRow, true) || in_array('email', $firstRow, true);
                if ($hasName && $hasEmail) {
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
        $colFirst = fn (...$names) => array_reduce($names, fn ($r, $n) => $r !== false ? $r : $col($n, $n), false);
        $cols = [
            'name' => $col('ชื่อ', 'name'),
            'email' => $col('อีเมล', 'email'),
            'phone' => $col('หมายเลขโทรศัพท์', 'phone'),
            'address' => $col('ที่อยู่', 'address'),
            'tax_id' => $col('เลขประจำตัวผู้เสียภาษี', 'tax_id'),
            'contract_start' => $colFirst('วันที่เริ่มสัญญา', 'วันเริ่มสัญญา', 'contract_start_date'),
            'contract_end' => $colFirst('วันที่สิ้นสุดสัญญา', 'วันสิ้นสุดสัญญา', 'contract_end_date'),
            'contract_notes' => $colFirst('บันทึกสัญญา', 'หมายเหตุสัญญา', 'contract_notes'),
            'latitude' => $col('ละติจูด', 'latitude'),
            'longitude' => $col('ลองจิจูด', 'longitude'),
            'zone' => $colFirst('โซน', 'zone', 'parameter_zone', 'Define Zone'),
        ];

        if ($cols['name'] === false || $cols['email'] === false || $cols['phone'] === false || $cols['address'] === false) {
            return redirect()->back()->with('error', __('CSV must have ชื่อ, อีเมล, หมายเลขโทรศัพท์, ที่อยู่ columns.'));
        }

        $parentId = $parentIdForImport;
        $authUser = User::find($parentId);
        $totalClient = $authUser->totalClient();
        $subscription = Subscription::find($authUser->subscription);
        if ($subscription->client_limit != 0 && $totalClient + count($rows) - 1 > $subscription->client_limit) {
            return redirect()->back()->with('error', __('Your client limit will be exceeded.'));
        }

        $userRole = Role::where('parent_id', $parentId)->where('name', 'client')->first();
        if (!$userRole) {
            return redirect()->back()->with('error', __('Client role not found.'));
        }

        $contract = getSettingsValByName('contract') ?? '';
        $updateExisting = (bool) $request->input('update_existing', false);
        $imported = 0;
        $skipped = 0;
        $errors = [];

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $name = trim($this->getCell($row, $cols['name']));
            $email = trim($this->getCell($row, $cols['email']));
            $phone = trim($this->getCell($row, $cols['phone']));
            $address = trim($this->getCell($row, $cols['address']));

            if ($name === '' || $email === '' || $phone === '' || $address === '') {
                $skipped++;
                continue;
            }

            $existingUser = User::where('email', $email)->where('parent_id', $parentId)->first();
            if ($existingUser) {
                if (!$updateExisting) {
                    $skipped++;
                    $errors[] = __('Row :row: Email :email already exists.', ['row' => $i + 1, 'email' => $email]);
                    continue;
                }
                $client = $existingUser;
                $clientDetail = Client::where('user_id', $client->id)->first();
                if (!$clientDetail) {
                    $skipped++;
                    continue;
                }
                $client->name = $name;
                $client->phone_number = $phone;
                $client->save();
                $clientDetail->address = $address;
                $clientDetail->tax_id = $this->getCell($row, $cols['tax_id']) ?: null;
                $clientDetail->contract_start_date = $this->parseDate($this->getCell($row, $cols['contract_start'])) ?? $clientDetail->contract_start_date;
                $clientDetail->contract_end_date = $this->parseDate($this->getCell($row, $cols['contract_end'])) ?? $clientDetail->contract_end_date;
                $clientDetail->contract_status = 'Runing';
                $clientDetail->contract_notes = $this->getCell($row, $cols['contract_notes']) ?: $clientDetail->contract_notes;
                $clientDetail->latitude = $this->singleLatLng($this->getCell($row, $cols['latitude']));
                $clientDetail->longitude = $this->singleLatLng($this->getCell($row, $cols['longitude']));
                $zoneCell = $cols['zone'] !== false ? trim((string) $this->getCell($row, $cols['zone'])) : '';
                $clientDetail->parameter_zone_id = $this->resolveImportedClientParameterZoneId($parentId, $zoneCell);
                $clientDetail->save();
                $imported++;
            } else {
                $client = new User();
                $client->name = $name;
                $client->email = $email;
                $client->phone_number = $phone;
                $client->password = \Hash::make(123456);
                $client->type = $userRole->name;
                $client->profile = 'avatar.jpg';
                $client->lang = 'english';
                $client->parent_id = $parentId;
                $client->email_verified_at = now();
                $client->save();
                $client->assignRole($userRole);

                $clientDetail = new Client();
                $clientDetail->user_id = $client->id;
                $clientDetail->client_id = $this->clientNumber();
                $clientDetail->parent_id = $parentId;
                $clientDetail->address = $address;
                $clientDetail->tax_id = $this->getCell($row, $cols['tax_id']) ?: null;
                $clientDetail->contract_start_date = $this->parseDate($this->getCell($row, $cols['contract_start'])) ?? now()->format('Y-m-d');
                $clientDetail->contract_end_date = $this->parseDate($this->getCell($row, $cols['contract_end'])) ?? now()->addYear()->format('Y-m-d');
                $clientDetail->contract_status = 'Runing';
                $clientDetail->contract_notes = $this->getCell($row, $cols['contract_notes']) ?: '-';
                $clientDetail->latitude = $this->singleLatLng($this->getCell($row, $cols['latitude']));
                $clientDetail->longitude = $this->singleLatLng($this->getCell($row, $cols['longitude']));
                $zoneCell = $cols['zone'] !== false ? trim((string) $this->getCell($row, $cols['zone'])) : '';
                $clientDetail->parameter_zone_id = $this->resolveImportedClientParameterZoneId($parentId, $zoneCell);
                $clientDetail->save();

                $Contract = new Contract();
                $Contract->user_id = $client->id;
                $Contract->contract = $contract;
                $Contract->parent_id = $parentId;
                $Contract->save();

                $imported++;
            }
        }

        $siteStats = ['main' => 0, 'sub_groups' => 0];
        if ($spreadsheet !== null) {
            $siteStats = $this->clientImportService->importSitesFromSpreadsheet($spreadsheet, $parentIdForImport);
        }

        $message = __('Imported :count client(s).', ['count' => $imported]);
        if ($skipped > 0) {
            $message .= ' ' . __('Skipped :count row(s).', ['count' => $skipped]);
        }
        if (($siteStats['main'] ?? 0) > 0 || ($siteStats['sub_groups'] ?? 0) > 0) {
            $message .= ' นำเข้าไซต์: ไซต์หลัก ' . (int) ($siteStats['main'] ?? 0) . ' แถว, กลุ่มไซต์ย่อย ' . (int) ($siteStats['sub_groups'] ?? 0) . ' กลุ่ม';
        }
        if (!empty($errors)) {
            return redirect()->back()->with('error', $message . ' ' . implode(' ', array_slice($errors, 0, 5)));
        }
        return redirect()->route('client.index')->with('success', $message);
    }

    private function getCell(array $row, $colIndex)
    {
        if ($colIndex === false || $colIndex === null) {
            return '';
        }
        return $row[$colIndex] ?? '';
    }

    /**
     * แปลงวันที่จาก Excel เป็น Y-m-d สำหรับ DB
     * รองรับ พ.ศ. (year > 2400 แปลงเป็น ค.ศ. โดย -543) และ ค.ศ. (ไม่แปลง)
     */
    private function parseDate($value): ?string
    {
        $value = trim($value ?? '');
        if ($value === '') {
            return null;
        }
        $year = null;
        $month = null;
        $day = null;

        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $value, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];
        } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $day = (int) $m[3];
        } elseif (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $m)) {
            $y = (int) $m[1];
            $a = (int) $m[2];
            $b = (int) $m[3];
            if ($a <= 12 && $b <= 31) {
                $year = $y;
                $month = $a;
                $day = $b;
            } elseif ($a <= 31 && $b <= 12) {
                $year = $y;
                $month = $b;
                $day = $a;
            }
        }

        if ($year !== null && $month >= 1 && $month <= 12 && $day >= 1 && $day <= 31) {
            if ($year > 2400) {
                $year -= 543;
            }
            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }
        return null;
    }

    /**
     * Get single latitude/longitude value for client (form may send array when both client + site fields exist).
     */
    private function singleLatLng($value)
    {
        if (is_array($value)) {
            $first = $value[0] ?? null;
            return $first !== null && $first !== '' ? $first : null;
        }
        return $value !== null && $value !== '' ? $value : null;
    }

    /**
     * Build location string: ที่อยู่ - ชื่อไซต์ (e.g. 123 ถนนตัวอย่าง แขวงตัวอย่าง เขตตัวอย่าง กรุงเทพมหานคร 10000 - ประตูหลัก)
     */
    private function buildLocationString(?string $address, ?string $siteName): string
    {
        $address = trim($address ?? '');
        $siteName = trim($siteName ?? '');
        if ($address === '' && $siteName === '') {
            return '';
        }
        if ($siteName === '') {
            return $address;
        }
        return $address . ' - ' . $siteName;
    }

    /**
     * Build sub_sites array from request for a given site index.
     */
    private function buildSubSitesFromRequest(Request $request, int $siteIndex): array
    {
        $subNames = $request->input("sub_site_name.{$siteIndex}", []);
        if (!is_array($subNames)) {
            return [];
        }
        $subs = [];
        foreach ($subNames as $i => $name) {
            $subInstruction = $request->input("sub_site_instruction.{$siteIndex}.{$i}", '');
            $subLat = $request->input("sub_latitude.{$siteIndex}.{$i}");
            $subLng = $request->input("sub_longitude.{$siteIndex}.{$i}");
            $subRadius = $request->input("sub_radius.{$siteIndex}.{$i}");
            $name = is_array($name) ? '' : ($name ?? '');
            $subInstruction = is_array($subInstruction) ? '' : $subInstruction;
            if (trim($name) === '' && trim($subInstruction) === '') {
                continue;
            }
            $subs[] = [
                'sub_site_name' => $name,
                'site_instruction' => $subInstruction,
                'latitude' => (is_array($subLat) || $subLat === null || $subLat === '') ? null : $subLat,
                'longitude' => (is_array($subLng) || $subLng === null || $subLng === '') ? null : $subLng,
                'radius' => (is_array($subRadius) || $subRadius === null || $subRadius === '') ? null : (int) $subRadius,
            ];
        }
        return $subs;
    }

    /**
     * @return array<string, string|int>
     */
    private function parameterZoneSelectOptions(): array
    {
        $rows = ParameterZone::where('parent_id', parentId())->orderBy('name')->pluck('name', 'id');

        return ['' => __('Select Zone')] + $rows->toArray();
    }

    private function resolveImportedClientParameterZoneId(int $parentId, string $zoneNameFromCell): ?int
    {
        $name = trim($zoneNameFromCell);
        if ($name === '') {
            return null;
        }

        $z = ParameterZone::where('parent_id', $parentId)->where('name', $name)->first();

        return $z?->id;
    }

    /**
     * Fill MK-01 marketing/billing fields on a Client model if the columns exist.
     */
    private function fillMarketingClientFields(Client $clientDetail, Request $request): void
    {
        if (Schema::hasColumn('clients', 'contact_person')) {
            $clientDetail->contact_person = $request->input('contact_person');
        }
        if (Schema::hasColumn('clients', 'contact_phone')) {
            $clientDetail->contact_phone = $request->input('contact_phone');
        }
        if (Schema::hasColumn('clients', 'authorized_signatory_name')) {
            $clientDetail->authorized_signatory_name = $request->input('authorized_signatory_name');
        }
        if (Schema::hasColumn('clients', 'authorized_signatory_title')) {
            $clientDetail->authorized_signatory_title = $request->input('authorized_signatory_title');
        }
        if (Schema::hasColumn('clients', 'billing_day')) {
            $clientDetail->billing_day = $request->filled('billing_day') ? (int) $request->input('billing_day') : null;
        }
        if (Schema::hasColumn('clients', 'billing_cycle')) {
            $clientDetail->billing_cycle = $request->input('billing_cycle');
        }
        if (Schema::hasColumn('clients', 'billing_condition')) {
            $clientDetail->billing_condition = $request->input('billing_condition');
        }
    }

    /**
     * JSON summary for Marketing auto-link across Quotation / Contract / Survey / Pre-opening docs.
     * Returns both `client_id` (clients.id) and `user_id` (clients.user_id).
     */
    public function summaryJson(Client $client)
    {
        if (!\Auth::check()) {
            abort(403);
        }

        if ((int) $client->parent_id !== (int) parentId() && !\Auth::user()->hasRole('super admin')) {
            abort(403);
        }

        $client->load(['users', 'location']);
        $user = $client->users;

        return response()->json([
            'client_id' => (int) $client->id,
            'user_id' => (int) $client->user_id,
            'name' => (string) ($user->name ?? ''),
            'email' => $user->email ?? null,
            'phone_number' => $user->phone_number ?? null,
            'tax_id' => $client->tax_id ?? null,
            'address' => $client->address ?? null,
            'contact_person' => $client->contact_person ?? null,
            'contact_phone' => $client->contact_phone ?? null,
            'authorized_signatory_name' => $client->authorized_signatory_name ?? null,
            'authorized_signatory_title' => $client->authorized_signatory_title ?? null,
            'billing_day' => $client->billing_day,
            'billing_cycle' => $client->billing_cycle ?? null,
            'billing_condition' => $client->billing_condition ?? null,
            'locations' => $client->location->map(static function (ClientLocation $loc) {
                return [
                    'id' => (int) $loc->id,
                    'client_id' => (int) $loc->client_id,
                    'site_name' => $loc->site_name,
                    'location' => $loc->location,
                    'site_instruction' => $loc->site_instruction,
                ];
            })->values(),
        ]);
    }
}

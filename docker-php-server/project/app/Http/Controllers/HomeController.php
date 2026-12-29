<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\complainant;
use App\Models\Contact;
use App\Models\Custom;
use App\Models\Expense;
use App\Models\FAQ;
use App\Models\HomePage;
use App\Models\Incident;
use App\Models\InvoiceNew;
use App\Models\Leave;
use App\Models\NoticeBoard;
use App\Models\PackageTransaction;
use App\Models\Page;
use App\Models\PersonnelRequest;
use App\Models\Quotation;
use App\Models\Scheduling;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\StockRequisition;
use App\Models\Subscription;
use App\Models\Support;
use App\Models\User;
use App\Services\Marketing\MarketingWorkflowLogService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        if (\Auth::check()) {
            $user = \Auth::user();
            if ($user->type == 'super admin') {
                $result['totalOrganization'] = User::where('type', 'owner')->count();
                $result['totalSubscription'] = Subscription::count();
                $result['totalTransaction'] = PackageTransaction::count();
                $result['totalIncome'] = PackageTransaction::sum('amount');
                $result['totalNote'] = NoticeBoard::where('parent_id', parentId())->count();
                $result['totalContact'] = Contact::where('parent_id', parentId())->count();

                $result['organizationByMonth'] = $this->organizationByMonth();
                $result['paymentByMonth'] = $this->paymentByMonth();

                return view('dashboard.super_admin', compact('result'));
            } else {
                $parentId = (int) parentId();
                $result['settings'] = settings();

                if (in_array($user->type, ['client', 'security guard'], true)) {
                    $eventData = $this->buildCalendarEvents($user, $parentId);
                    $Clokin = Attendance::where('guard_id', $user->id)->OrderBy('date', 'desc')->first();
                    $canClokin = !empty($Clokin) && empty($Clokin->end_time) ? $Clokin->id : 0;

                    $Incident_query = Incident::where('parent_id', $parentId);
                    if ($user->type === 'client') {
                        $Incident_query->where('client_id', $user->id);
                    }
                    if ($user->type === 'security guard') {
                        $Incident_query->where('guard_id', $user->id);
                    }
                    $result['Incident'] = $Incident_query->count();
                    $result['totalLeave'] = Leave::where('guard_id', $user->id)->where('status', 'Approve')->count();
                    $result['Complaints'] = complainant::where('reported_by_id', $user->id)->count();
                    $result['totalMycomplaint'] = complainant::where('against_id', $user->id)->count();
                    $schedulings_query = Scheduling::where('parent_id', $parentId)
                        ->where('start_date', '<=', Carbon::now()->toDateString())
                        ->where('end_date', '>=', Carbon::now()->toDateString());
                    if ($user->type === 'client') {
                        $schedulings_query->Where('client', $user->id);
                    }
                    if ($user->type === 'security guard') {
                        $schedulings_query->Where('guard_id', $user->id);
                    }
                    $result['TodaySchedule'] = $schedulings_query->count();

                    return view('dashboard.notowner', compact('result', 'eventData', 'canClokin'));
                }

                $dashboardMode = $this->resolveDashboardMode($user);
                $showCompanyOverview = in_array($dashboardMode, ['owner', 'ceo'], true);
                $showDashboardExpense = in_array($dashboardMode, ['owner', 'ceo'], true);
                $showScheduleCalendar = in_array($dashboardMode, ['owner', 'operations'], true)
                    || ($dashboardMode === 'default' && $user->can('manage scheduling'));

                $result['dashboardMode'] = $dashboardMode;
                $result['showCompanyOverview'] = $showCompanyOverview;
                $result['showDashboardExpense'] = $showDashboardExpense;
                $result['showScheduleCalendar'] = $showScheduleCalendar;

                $result['totalNote'] = NoticeBoard::where('parent_id', $parentId)->count();
                $result['totalContact'] = Contact::where('parent_id', $parentId)->count();
                $result['totalGuards'] = in_array($dashboardMode, ['owner', 'ceo', 'operations', 'hr', 'default'], true)
                    ? User::where('parent_id', $parentId)->where('type', 'security guard')->count()
                    : 0;
                $result['totalClients'] = in_array($dashboardMode, ['owner', 'ceo', 'default'], true)
                    ? User::where('parent_id', $parentId)->where('type', 'client')->count()
                    : 0;
                $result['todayLeaves'] = in_array($dashboardMode, ['owner', 'ceo', 'operations', 'hr', 'default'], true)
                    ? Leave::where('parent_id', $parentId)
                        ->where('start_date', '<=', Carbon::now()->toDateString())
                        ->where('end_date', '>=', Carbon::now()->toDateString())
                        ->count()
                    : 0;

                if ($showDashboardExpense) {
                    $result['totalExpense'] = Expense::where('parent_id', $parentId)->sum('amount');
                    $result['expenseByMonth'] = $this->expenseByMonth();
                } else {
                    $result['totalExpense'] = 0;
                    $result['expenseByMonth'] = ['label' => [], 'expense' => []];
                }

                $eventData = $showScheduleCalendar ? $this->buildCalendarEvents($user, $parentId) : [];
                $canClokin = 0;
                $roleDashboard = $this->buildRoleDashboardData($user, $dashboardMode, $parentId, $result);
                $dashboardSections = $this->widgetSections($user, (string) ($roleDashboard['mode'] ?? $dashboardMode));

                return view('dashboard.index', compact('result', 'eventData', 'canClokin', 'roleDashboard', 'dashboardSections'));
            }
        } else {
            if (!file_exists(setup())) {
                header('location:install');
                die;
            } else {

                $landingPage = getSettingsValByName('landing_page');
                if ($landingPage == 'on') {
                    $subscriptions = Subscription::get();
                    $menus = Page::where('enabled', 1)->get();
                    $FAQs = FAQ::where('enabled', 1)->get();
                    return view('layouts.landing', compact('subscriptions', 'menus', 'FAQs'));
                } else {
                    return redirect()->route('login');
                }
            }
        }
    }

    public const WIDGET_SECTIONS = ['header', 'cards', 'list'];

    /**
     * TOR SYS-13: ลำดับ/การเปิด-ปิด widget ของ dashboard ต่อผู้ใช้ต่อโหมด
     * @return list<string>
     */
    private function widgetSections(User $user, string $mode): array
    {
        try {
            $map = json_decode((string) ($user->dashboard_widgets ?? ''), true);
        } catch (\Throwable $e) {
            $map = null;
        }
        if (! is_array($map) || ! is_array($map[$mode] ?? null)) {
            return self::WIDGET_SECTIONS;
        }
        $sel = array_values(array_unique(array_filter(
            $map[$mode],
            fn ($k) => in_array((string) $k, self::WIDGET_SECTIONS, true)
        )));

        return $sel !== [] ? $sel : self::WIDGET_SECTIONS;
    }

    /**
     * TOR SYS-13: จอตั้งค่า widget — บันทึกผ่าน ajax จาก modal ใน role_section.blade
     */
    public function saveWidgets(\Illuminate\Http\Request $request)
    {
        $user = \Auth::user();
        if (! $user) {
            return response()->json(['ok' => false], 401);
        }

        $mode = (string) $request->input('mode', 'default');
        if (preg_match('/^[a-z_]{3,24}$/', $mode) !== 1) {
            $mode = 'default';
        }
        $clean = array_values(array_unique(array_filter(
            (array) $request->input('sections', []),
            fn ($k) => in_array((string) $k, self::WIDGET_SECTIONS, true)
        )));
        if ($clean === []) {
            $clean = self::WIDGET_SECTIONS;
        }

        try {
            $map = json_decode((string) ($user->dashboard_widgets ?? ''), true);
            if (! is_array($map)) {
                $map = [];
            }
            $map[$mode] = $clean;
            $user->dashboard_widgets = json_encode($map, JSON_UNESCAPED_UNICODE);
            $user->save();

            return response()->json(['ok' => true, 'sections' => $clean]);
        } catch (\Throwable $e) {
            \Log::error('Dashboard widget prefs save failed: ' . $e->getMessage(), ['user_id' => $user->id]);

            return response()->json(['ok' => false], 422);
        }
    }

    private function resolveDashboardMode(User $user): string
    {
        $uType = strtolower(trim((string) ($user->type ?? '')));
        if ($uType === 'owner') {
            return 'owner';
        }
        if (MarketingWorkflowLogService::isExecutive($user)) {
            return 'ceo';
        }

        $isPatrolOnly = ($uType === 'patrol' || $user->hasRole('Patrol') || $user->hasRole('Test - Patrol'))
            && !in_array($uType, ['super admin', 'owner', 'manager', 'operations'], true)
            && !$user->can('manage user')
            && !$user->can('manage op site survey');
        if ($isPatrolOnly) {
            return 'patrol';
        }

        if (MarketingWorkflowLogService::isMarketingManager($user)) {
            return 'mk_manager';
        }

        if ($user->can('manage op site survey') || $uType === 'operations') {
            return 'operations';
        }

        if ($user->can('manage marketing workspace') || $uType === 'marketing') {
            return 'marketing';
        }

        if ($user->can('manage personnel request') || $uType === 'hr') {
            return 'hr';
        }

        if ($user->can('manage invoice-new') || $user->can('view billing status') || $uType === 'finance') {
            return 'finance';
        }

        // เจ้าหน้าที่และหัวหน้าคลังมีสิทธิ์จัดซื้อด้วย จึงต้องแยกออกก่อนฝ่ายจัดซื้อ
        if (app(\App\Services\StockRequisitionAccess::class)->canDisburse($user)) {
            return 'warehouse';
        }

        // TOR SYS-13: function ระดับจัดซื้อ — เดิมใช้หน้าเดียวกับ finance/warehouse
        if ($user->can('manage purchase request') || $user->can('manage purchase order') || $uType === 'procurement') {
            return 'procurement';
        }

        if ($user->can('manage stock requisition') || $user->can('manage stock') || in_array($uType, ['resource', 'warehouse'], true)) {
            return 'warehouse';
        }

        return 'default';
    }

    private function buildCalendarEvents(User $user, int $parentId): array
    {
        $schedulings_query = DB::table('schedulings')
            ->select('schedulings.*', 'user_clients.name as client_name', 'user_guards.name as guard_name', 'client_locations.location as location', 'duty_times.title as duty_name')
            ->leftJoin('users as user_clients', 'user_clients.id', '=', 'schedulings.client')
            ->leftJoin('users as user_guards', 'user_guards.id', '=', 'schedulings.guard_id')
            ->leftJoin('duty_times', 'duty_times.id', '=', 'schedulings.duty_time')
            ->leftJoin('client_locations', 'schedulings.location', '=', 'client_locations.id')
            ->where('schedulings.parent_id', $parentId);

        if ($user->type === 'client') {
            $schedulings_query->Where('schedulings.client', $user->id);
        }
        if ($user->type === 'security guard') {
            $schedulings_query->Where('schedulings.guard_id', $user->id);
        }

        $schedulings = $schedulings_query->orderBy('schedulings.id', 'desc')->get();
        $eventData = [];
        foreach ($schedulings as $item) {
            $guardName = $item->guard_name ?? '';
            $clientName = $item->client_name ?? '';
            $assignment = array_filter([$guardName, $clientName]);
            $titleSuffix = !empty($assignment) ? ' (' . implode(' - ', $assignment) . ')' : '';
            $eventData[] = [
                'title' => ($item->duty_name ?? '') . $titleSuffix,
                'start' => $item->start_date,
                'end' => $item->end_date,
                'location' => $item->location ?? '',
                'guardName' => $guardName,
                'clientName' => $clientName,
            ];
        }

        return $eventData;
    }

    private function buildRoleDashboardData(User $user, string $mode, int $parentId, array $result): array
    {
        $data = [
            'mode' => $mode,
            'role_badge' => '',
            'heading' => '',
            'subheading' => '',
            'quick_actions' => [],
            'cards' => [],
            'list_title' => '',
            'list_empty' => '',
            'list_more_url' => null,
            'list_more_label' => null,
            'items' => [],
        ];

        try {
            if ($mode === 'patrol') {
                $base = SiteSurveyInfo::query()
                    ->where('parent_id', $parentId)
                    ->where('patrol_user_id', (int) $user->id);

                $assigned = (clone $base)->where('status', 'patrol_assigned')->count();
                $inProgress = (clone $base)->whereIn('status', ['in_progress', 'patrol_returned'])->count();
                $submitted = (clone $base)->where('status', 'patrol_completed')->count();
                $done = (clone $base)->where('status', 'returned')->count();

                $rows = (clone $base)
                    ->orderByRaw("CASE status WHEN 'patrol_assigned' THEN 1 WHEN 'patrol_returned' THEN 2 WHEN 'in_progress' THEN 3 WHEN 'patrol_completed' THEN 4 ELSE 5 END")
                    ->orderByDesc('id')
                    ->limit(8)
                    ->get();

                $data['role_badge'] = __('สายตรวจ');
                $data['heading'] = __('สรุปงานสำรวจหน้างานของคุณ');
                $data['subheading'] = __('แสดงเฉพาะใบสำรวจหน้างานที่คุณได้รับมอบหมายเท่านั้น');
                $data['quick_actions'] = [
                    ['label' => __('กล่องงานสำรวจสายตรวจ'), 'url' => route('marketing.workflow.patrol.inbox'), 'icon' => 'ti-clipboard-check', 'primary' => true],
                    ['label' => __('ประวัติงานสายตรวจของฉัน'), 'url' => route('patrol-work.index'), 'icon' => 'ti-history', 'primary' => false],
                ];
                $data['cards'] = [
                    ['label' => __('รอรับงานสำรวจ'), 'value' => $assigned, 'icon' => 'ti-bell-ringing', 'tone' => 'danger', 'notify' => $assigned > 0, 'url' => route('marketing.workflow.patrol.inbox')],
                    ['label' => __('กำลังลงพื้นที่ / แก้ไข'), 'value' => $inProgress, 'icon' => 'ti-map-pin', 'tone' => 'warning', 'notify' => $inProgress > 0, 'url' => route('marketing.workflow.patrol.inbox')],
                    ['label' => __('ส่งผลรอฝ่ายปฏิบัติการตรวจ'), 'value' => $submitted, 'icon' => 'ti-send', 'tone' => 'info', 'notify' => false, 'url' => route('marketing.workflow.patrol.inbox')],
                    ['label' => __('สำรวจเสร็จสิ้นแล้ว'), 'value' => $done, 'icon' => 'ti-circle-check', 'tone' => 'success', 'notify' => false, 'url' => route('marketing.workflow.patrol.inbox')],
                ];
                $data['list_title'] = __('รายการสำรวจหน้างานที่ได้รับมอบหมาย');
                $data['list_empty'] = __('ยังไม่มีงานสำรวจหน้างานที่ได้รับมอบหมายในขณะนี้');
                $data['list_more_url'] = route('marketing.workflow.patrol.inbox');
                $data['list_more_label'] = __('ดูทั้งหมดในกล่องงานสายตรวจ');
                foreach ($rows as $sv) {
                    $statusMap = [
                        'patrol_assigned' => [__('รอรับงาน'), 'warning'],
                        'patrol_returned' => [__('ฝ่ายปฏิบัติการส่งกลับแก้ไข'), 'danger'],
                        'in_progress' => [__('กำลังลงพื้นที่'), 'info'],
                        'patrol_completed' => [__('ส่งผลแล้ว รอฝ่ายปฏิบัติการตรวจ'), 'primary'],
                        'returned' => [__('เสร็จสิ้น'), 'success'],
                    ];
                    [$stLabel, $stTone] = $statusMap[$sv->status] ?? [$sv->status, 'secondary'];
                    $data['items'][] = [
                        'code' => $sv->survey_no ?: ('SUR-' . $sv->id),
                        'title' => $sv->establishment_name ?: '-',
                        'subtitle' => trim(($sv->location ?: '-') . ($sv->survey_schedule_at ? ' | ' . __('นัดหมาย') . ': ' . btDate(Carbon::parse($sv->survey_schedule_at), 'd/m/Y H:i') : '')),
                        'status_label' => $stLabel,
                        'status_tone' => $stTone,
                        'updated_at' => btDate($sv->updated_at, 'd/m/Y H:i'),
                        'url' => route('marketing.v24.patrol.survey', $sv->id),
                        'action_label' => in_array($sv->status, ['patrol_assigned', 'in_progress', 'patrol_returned'], true) ? __('เปิดบันทึกผล') : __('ดูรายละเอียด'),
                    ];
                }
            } elseif ($mode === 'mk_manager') {
                $pendingQt = Quotation::where('parent_id', $parentId)->where('approval_status', 'pending_mk_manager')->orderByDesc('id')->get();
                $pendingCt = SecurityEmploymentContract::where('parent_id', $parentId)->where('executive_approval_status', 'pending_mk_manager')->orderByDesc('id')->get();
                $pendingTotal = $pendingQt->count() + $pendingCt->count();

                $waitingExec = Quotation::where('parent_id', $parentId)->where('approval_status', 'pending_executive')->count()
                    + SecurityEmploymentContract::where('parent_id', $parentId)->where('executive_approval_status', 'pending_executive')->count();
                $acceptedQt = Quotation::where('parent_id', $parentId)->where('customer_status', 'accepted')->count();
                $signedCt = SecurityEmploymentContract::where('parent_id', $parentId)->where('customer_sign_status', 'signed')->count();

                $data['role_badge'] = __('หัวหน้าฝ่ายการตลาด');
                $data['heading'] = __('สรุปเอกสารรอตรวจสอบ (หัวหน้าฝ่ายการตลาด)');
                $data['subheading'] = __('ตรวจทานใบเสนอราคาและสัญญาจ้างก่อนส่งต่อผู้บริหารอนุมัติ');
                $data['quick_actions'] = [
                    ['label' => __('พื้นที่งานระหว่างแผนก'), 'url' => route('marketing.v24.workspace', ['tab' => 'inbox']), 'icon' => 'ti-layout-kanban', 'primary' => true],
                ];
                $data['cards'] = [
                    ['label' => __('รอหัวหน้าการตลาดตรวจ'), 'value' => $pendingTotal, 'icon' => 'ti-file-check', 'tone' => 'danger', 'notify' => $pendingTotal > 0, 'url' => route('marketing.v24.workspace', ['tab' => 'inbox'])],
                    ['label' => __('ส่งต่อรอผู้บริหารอนุมัติ'), 'value' => $waitingExec, 'icon' => 'ti-send', 'tone' => 'warning', 'notify' => false, 'url' => route('marketing.v24.workspace', ['tab' => 'outbox'])],
                    ['label' => __('ใบเสนอราคาลูกค้าตอบรับ'), 'value' => $acceptedQt, 'icon' => 'ti-file-invoice', 'tone' => 'info', 'notify' => false, 'url' => route('marketing.v24.workspace', ['tab' => 'history', 'type' => 'quotation'])],
                    ['label' => __('สัญญาลงนามแล้ว'), 'value' => $signedCt, 'icon' => 'ti-writing-sign', 'tone' => 'success', 'notify' => false, 'url' => route('marketing.v24.workspace', ['tab' => 'history', 'type' => 'contract'])],
                ];
                $data['list_title'] = __('เอกสารรอหัวหน้าฝ่ายการตลาดตรวจสอบ');
                $data['list_empty'] = __('ไม่มีเอกสารค้างตรวจในขณะนี้');
                $data['list_more_url'] = route('marketing.v24.workspace', ['tab' => 'inbox']);
                $data['list_more_label'] = __('เปิดพื้นที่งานระหว่างแผนก');

                foreach ($pendingQt->take(5) as $qt) {
                    $data['items'][] = [
                        'code' => $qt->quotation_prefix_id ?: ('QT-' . $qt->id),
                        'title' => $qt->customer_name ?: '-',
                        'subtitle' => __('ใบเสนอราคา') . ' | ' . number_format((float) $qt->grand_total, 2) . ' ' . __('บาท'),
                        'status_label' => __('รอหัวหน้าการตลาดตรวจ'),
                        'status_tone' => 'warning',
                        'updated_at' => btDate($qt->updated_at, 'd/m/Y H:i'),
                        'url' => route('marketing.v24.quotation.show', $qt->id),
                        'action_label' => __('ตรวจสอบ'),
                    ];
                }
                foreach ($pendingCt->take(5) as $ct) {
                    $data['items'][] = [
                        'code' => $ct->contract_no ?: ('CT-' . $ct->id),
                        'title' => $ct->employer_company_name ?: '-',
                        'subtitle' => __('สัญญาจ้างรักษาความปลอดภัย') . ' | ' . number_format((float) $ct->total_amount, 2) . ' ' . __('บาท'),
                        'status_label' => __('รอหัวหน้าการตลาดตรวจ'),
                        'status_tone' => 'warning',
                        'updated_at' => btDate($ct->updated_at, 'd/m/Y H:i'),
                        'url' => route('marketing.v24.contract.show', $ct->id),
                        'action_label' => __('ตรวจสอบ'),
                    ];
                }
            } elseif ($mode === 'marketing') {
                $surveysReadyQt = SiteSurveyInfo::where('parent_id', $parentId)
                    ->where('status', 'returned')
                    ->whereNull('quotation_id')
                    ->orderByDesc('id')
                    ->get();
                $qtActionable = Quotation::where('parent_id', $parentId)
                    ->where(function ($q) {
                        $q->whereIn('approval_status', ['mk_manager_rejected', 'rejected'])
                            ->orWhere(function ($q2) {
                                $q2->where('approval_status', 'approved')->where('customer_status', 'pending');
                            });
                    })
                    ->orderByDesc('id')
                    ->get();
                $ctActionable = SecurityEmploymentContract::where('parent_id', $parentId)
                    ->where(function ($q) {
                        $q->whereIn('executive_approval_status', ['mk_manager_rejected', 'rejected'])
                            ->orWhere('customer_sign_status', 'revision_requested')
                            ->orWhere(function ($q2) {
                                $q2->where('executive_approval_status', 'approved')->where('customer_sign_status', 'pending');
                            });
                    })
                    ->orderByDesc('id')
                    ->get();

                $inboxTotal = $surveysReadyQt->count() + $qtActionable->count() + $ctActionable->count();
                $surveysInFlight = SiteSurveyInfo::where('parent_id', $parentId)
                    ->whereIn('status', ['requested', 'scheduled', 'patrol_assigned', 'in_progress', 'patrol_completed', 'patrol_returned'])
                    ->count();
                $pendingApproval = Quotation::where('parent_id', $parentId)->whereIn('approval_status', ['pending_mk_manager', 'pending_executive'])->count()
                    + SecurityEmploymentContract::where('parent_id', $parentId)->whereIn('executive_approval_status', ['pending_mk_manager', 'pending_executive'])->count();
                $signedCt = SecurityEmploymentContract::where('parent_id', $parentId)->where('customer_sign_status', 'signed')->count();

                $data['role_badge'] = __('ฝ่ายการตลาด');
                $data['heading'] = __('สรุปงานฝ่ายการตลาด');
                $data['subheading'] = __('ติดตามใบสำรวจหน้างาน ใบเสนอราคา และสัญญาจ้างที่ต้องดำเนินการต่อ');
                $data['quick_actions'] = [
                    ['label' => __('พื้นที่งานระหว่างแผนก'), 'url' => route('marketing.v24.workspace', ['tab' => 'inbox']), 'icon' => 'ti-layout-kanban', 'primary' => true],
                    ['label' => __('สร้างใบสำรวจหน้างาน'), 'url' => route('marketing.v24.survey.create'), 'icon' => 'ti-map-pin-plus', 'primary' => false],
                    ['label' => __('สร้างใบเสนอราคา'), 'url' => route('marketing.v24.quotation.create'), 'icon' => 'ti-file-plus', 'primary' => false],
                ];
                $data['cards'] = [
                    ['label' => __('งานที่ต้องทำ'), 'value' => $inboxTotal, 'icon' => 'ti-inbox', 'tone' => 'danger', 'notify' => $inboxTotal > 0, 'url' => route('marketing.v24.workspace', ['tab' => 'inbox'])],
                    ['label' => __('ใบสำรวจรอฝ่ายปฏิบัติการ / สายตรวจ'), 'value' => $surveysInFlight, 'icon' => 'ti-map-2', 'tone' => 'info', 'notify' => false, 'url' => route('marketing.v24.workspace', ['tab' => 'outbox', 'type' => 'survey'])],
                    ['label' => __('รอหัวหน้าการตลาด / ผู้บริหารอนุมัติ'), 'value' => $pendingApproval, 'icon' => 'ti-hourglass', 'tone' => 'warning', 'notify' => false, 'url' => route('marketing.v24.workspace', ['tab' => 'outbox'])],
                    ['label' => __('สัญญาลงนามแล้ว'), 'value' => $signedCt, 'icon' => 'ti-circle-check', 'tone' => 'success', 'notify' => false, 'url' => route('marketing.v24.workspace', ['tab' => 'history', 'type' => 'contract'])],
                ];
                $data['list_title'] = __('รายการงานที่ต้องดำเนินการต่อ (ฝ่ายการตลาด)');
                $data['list_empty'] = __('ไม่มีงานค้างที่ต้องดำเนินการในขณะนี้');
                $data['list_more_url'] = route('marketing.v24.workspace', ['tab' => 'inbox']);
                $data['list_more_label'] = __('ดูทั้งหมดในพื้นที่งานระหว่างแผนก');

                foreach ($surveysReadyQt->take(4) as $sv) {
                    $data['items'][] = [
                        'code' => $sv->survey_no ?: ('SUR-' . $sv->id),
                        'title' => $sv->establishment_name ?: '-',
                        'subtitle' => __('ใบสำรวจเสร็จแล้ว — พร้อมออกใบเสนอราคา'),
                        'status_label' => __('รอออกใบเสนอราคา'),
                        'status_tone' => 'info',
                        'updated_at' => btDate($sv->updated_at, 'd/m/Y H:i'),
                        'url' => route('marketing.v24.survey.show', $sv->id),
                        'action_label' => __('เปิดใบสำรวจ'),
                    ];
                }
                foreach ($qtActionable->take(4) as $qt) {
                    $isRejected = in_array($qt->approval_status, ['mk_manager_rejected', 'rejected'], true);
                    $data['items'][] = [
                        'code' => $qt->quotation_prefix_id ?: ('QT-' . $qt->id),
                        'title' => $qt->customer_name ?: '-',
                        'subtitle' => __('ใบเสนอราคา') . ' | ' . number_format((float) $qt->grand_total, 2) . ' ' . __('บาท'),
                        'status_label' => $isRejected ? __('ส่งกลับแก้ไข') : __('อนุมัติแล้ว รอบันทึกผลลูกค้า'),
                        'status_tone' => $isRejected ? 'danger' : 'success',
                        'updated_at' => btDate($qt->updated_at, 'd/m/Y H:i'),
                        'url' => route('marketing.v24.quotation.show', $qt->id),
                        'action_label' => __('ดำเนินการต่อ'),
                    ];
                }
                foreach ($ctActionable->take(4) as $ct) {
                    $isRejected = in_array($ct->executive_approval_status, ['mk_manager_rejected', 'rejected'], true) || $ct->customer_sign_status === 'revision_requested';
                    $data['items'][] = [
                        'code' => $ct->contract_no ?: ('CT-' . $ct->id),
                        'title' => $ct->employer_company_name ?: '-',
                        'subtitle' => __('สัญญาจ้างรักษาความปลอดภัย') . ' | ' . number_format((float) $ct->total_amount, 2) . ' ' . __('บาท'),
                        'status_label' => $isRejected ? __('ส่งกลับแก้ไข') : __('อนุมัติแล้ว พร้อมส่งลูกค้าลงนาม'),
                        'status_tone' => $isRejected ? 'danger' : 'success',
                        'updated_at' => btDate($ct->updated_at, 'd/m/Y H:i'),
                        'url' => route('marketing.v24.contract.show', $ct->id),
                        'action_label' => __('ดำเนินการต่อ'),
                    ];
                }
            } elseif ($mode === 'operations') {
                $needAssign = SiteSurveyInfo::where('parent_id', $parentId)->where('status', 'requested')->count();
                $needReview = SiteSurveyInfo::where('parent_id', $parentId)->where('status', 'patrol_completed')->count();
                $signedContracts = SecurityEmploymentContract::where('parent_id', $parentId)->where('customer_sign_status', 'signed')->count();

                $opSurveys = SiteSurveyInfo::where('parent_id', $parentId)
                    ->whereIn('status', ['requested', 'patrol_completed', 'patrol_assigned', 'in_progress'])
                    ->orderByRaw("CASE status WHEN 'requested' THEN 1 WHEN 'patrol_completed' THEN 2 WHEN 'patrol_assigned' THEN 3 ELSE 4 END")
                    ->orderByDesc('id')
                    ->limit(8)
                    ->get();

                $data['role_badge'] = __('ฝ่ายปฏิบัติการ');
                $data['heading'] = __('สรุปงานฝ่ายปฏิบัติการ');
                $data['subheading'] = __('มอบหมายสายตรวจ ตรวจผลสำรวจ และติดตามกำลังพล/ตารางเวร รปภ.');
                $data['quick_actions'] = [
                    ['label' => __('คำขอสำรวจหน้างาน'), 'url' => route('operations.v24.surveys.index'), 'icon' => 'ti-clipboard-list', 'primary' => true],
                    ['label' => __('รายการส่งต่อเปิดหน่วยงานใหม่'), 'url' => route('marketing.handoff.index'), 'icon' => 'ti-building-plus', 'primary' => false],
                ];
                $data['cards'] = [
                    ['label' => __('รอมอบหมายสายตรวจ'), 'value' => $needAssign, 'icon' => 'ti-user-plus', 'tone' => 'danger', 'notify' => $needAssign > 0, 'url' => route('operations.v24.surveys.index', ['status' => 'requested'])],
                    ['label' => __('รอฝ่ายปฏิบัติการตรวจผลสำรวจ'), 'value' => $needReview, 'icon' => 'ti-checklist', 'tone' => 'warning', 'notify' => $needReview > 0, 'url' => route('operations.v24.surveys.index', ['status' => 'patrol_completed'])],
                    ['label' => __('สัญญาใหม่พร้อมเปิดหน่วยงาน'), 'value' => $signedContracts, 'icon' => 'ti-building-community', 'tone' => 'success', 'notify' => false, 'url' => route('marketing.handoff.index')],
                    ['label' => __('รปภ. ทั้งหมด / ลาวันนี้'), 'value' => ($result['totalGuards'] ?? 0) . ' / ' . ($result['todayLeaves'] ?? 0), 'icon' => 'ti-users', 'tone' => 'info', 'notify' => false, 'url' => null],
                ];
                $data['list_title'] = __('คำขอสำรวจหน้างานที่ต้องดำเนินการ');
                $data['list_empty'] = __('ไม่มีคำขอสำรวจหน้างานค้างในขณะนี้');
                $data['list_more_url'] = route('operations.v24.surveys.index');
                $data['list_more_label'] = __('ดูคำขอสำรวจทั้งหมด');

                foreach ($opSurveys as $sv) {
                    $map = [
                        'requested' => [__('รอมอบหมายสายตรวจ'), 'danger', __('มอบหมายสายตรวจ')],
                        'patrol_completed' => [__('รอตรวจผลสำรวจ'), 'warning', __('ตรวจผลสำรวจ')],
                        'patrol_assigned' => [__('สายตรวจรอรับงาน'), 'info', __('ดูรายละเอียด')],
                        'in_progress' => [__('สายตรวจกำลังลงพื้นที่'), 'primary', __('ดูรายละเอียด')],
                    ];
                    [$stLabel, $stTone, $actLabel] = $map[$sv->status] ?? [$sv->status, 'secondary', __('ดูรายละเอียด')];
                    $data['items'][] = [
                        'code' => $sv->survey_no ?: ('SUR-' . $sv->id),
                        'title' => $sv->establishment_name ?: '-',
                        'subtitle' => $sv->location ?: '-',
                        'status_label' => $stLabel,
                        'status_tone' => $stTone,
                        'updated_at' => btDate($sv->updated_at, 'd/m/Y H:i'),
                        'url' => route('operations.v24.surveys.show', $sv->id),
                        'action_label' => $actLabel,
                    ];
                }
            } elseif ($mode === 'hr') {
                $prPending = PersonnelRequest::where('parent_id', $parentId)
                    ->whereNotIn('status', ['approved', 'completed', 'rejected'])
                    ->count();
                $prTotal = PersonnelRequest::where('parent_id', $parentId)->count();
                $recentPrs = PersonnelRequest::where('parent_id', $parentId)
                    ->with(['clientLocation'])
                    ->orderByDesc('id')
                    ->limit(8)
                    ->get();

                $data['role_badge'] = __('ฝ่ายบุคคล');
                $data['heading'] = __('สรุปงานฝ่ายบุคคลและสรรหากำลังพล');
                $data['subheading'] = __('ติดตามใบขอกำลังพล จำนวนเจ้าหน้าที่ รปภ. และการลางานวันนี้');
                $data['quick_actions'] = [
                    ['label' => __('ใบขอกำลังพล'), 'url' => route('personnel-request.index'), 'icon' => 'ti-user-search', 'primary' => true],
                ];
                $data['cards'] = [
                    ['label' => __('ใบขอกำลังพลรอดำเนินการ'), 'value' => $prPending, 'icon' => 'ti-user-plus', 'tone' => 'danger', 'notify' => $prPending > 0, 'url' => route('personnel-request.index')],
                    ['label' => __('ใบขอกำลังพลทั้งหมด'), 'value' => $prTotal, 'icon' => 'ti-file-description', 'tone' => 'info', 'notify' => false, 'url' => route('personnel-request.index')],
                    ['label' => __('Total Guard'), 'value' => $result['totalGuards'] ?? 0, 'icon' => 'ti-users', 'tone' => 'success', 'notify' => false, 'url' => null],
                    ['label' => __('Today Leave'), 'value' => $result['todayLeaves'] ?? 0, 'icon' => 'ti-history', 'tone' => 'warning', 'notify' => false, 'url' => null],
                ];
                $data['list_title'] = __('ใบขอกำลังพลล่าสุด');
                $data['list_empty'] = __('ยังไม่มีใบขอกำลังพลในระบบ');
                $data['list_more_url'] = route('personnel-request.index');
                $data['list_more_label'] = __('ดูใบขอกำลังพลทั้งหมด');

                foreach ($recentPrs as $pr) {
                    $qty = (int) ($pr->qty_security_guard_male ?? 0) + (int) ($pr->qty_security_guard_female ?? 0);
                    $st = (string) ($pr->status ?: 'pending');
                    $tone = match ($st) {
                        'approved', 'completed' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    };
                    $data['items'][] = [
                        'code' => 'PR-#' . $pr->id,
                        'title' => $pr->requester_department ?: (optional($pr->clientLocation)->location ?: '-'),
                        'subtitle' => __('ต้องการกำลังพล') . ' ' . $qty . ' ' . __('นาย') . ($pr->required_date ? ' | ' . __('วันที่ต้องการ') . ': ' . btDate($pr->required_date, 'd/m/Y') : ''),
                        'status_label' => __(['pending' => 'รอดำเนินการ', 'submitted' => 'ส่งแล้ว', 'approved' => 'อนุมัติแล้ว', 'completed' => 'เสร็จสิ้น', 'rejected' => 'ไม่อนุมัติ', 'draft' => 'ฉบับร่าง'][$st] ?? $st),
                        'status_tone' => $tone,
                        'updated_at' => btDate($pr->updated_at, 'd/m/Y H:i'),
                        'url' => route('personnel-request.show', $pr->id),
                        'action_label' => __('ดูรายละเอียด'),
                    ];
                }
            } elseif ($mode === 'finance') {
                $contractsWaitingBilling = SecurityEmploymentContract::where('parent_id', $parentId)
                    ->where('customer_sign_status', 'signed')
                    ->whereNull('invoice_new_id')
                    ->count();
                $invPending = InvoiceNew::where('parent_id', $parentId)->where('status', InvoiceNew::STATUS_PENDING)->count();
                $invCompleted = InvoiceNew::where('parent_id', $parentId)->where('status', InvoiceNew::STATUS_COMPLETED)->count();
                $invTotal = InvoiceNew::where('parent_id', $parentId)->count();

                $recentInvoices = InvoiceNew::where('parent_id', $parentId)
                    ->orderByDesc('id')
                    ->limit(8)
                    ->get();

                $data['role_badge'] = __('ฝ่ายการเงินและบัญชี');
                $data['heading'] = __('สรุปงานการเงินและวางบิล');
                $data['subheading'] = __('ติดตามสัญญาใหม่รอตั้งวางบิลและสถานะใบแจ้งหนี้ล่าสุด');
                $data['quick_actions'] = [
                    ['label' => __('รายการใบแจ้งหนี้'), 'url' => route('invoice-new.index'), 'icon' => 'ti-file-invoice', 'primary' => true],
                ];
                $data['cards'] = [
                    ['label' => __('สัญญาใหม่รอออกใบแจ้งหนี้'), 'value' => $contractsWaitingBilling, 'icon' => 'ti-receipt', 'tone' => 'danger', 'notify' => $contractsWaitingBilling > 0, 'url' => route('invoice-new.index')],
                    ['label' => __('ใบแจ้งหนี้รอดำเนินการ'), 'value' => $invPending, 'icon' => 'ti-clock', 'tone' => 'warning', 'notify' => $invPending > 0, 'url' => route('invoice-new.index')],
                    ['label' => __('ใบแจ้งหนี้เสร็จสิ้น'), 'value' => $invCompleted, 'icon' => 'ti-circle-check', 'tone' => 'success', 'notify' => false, 'url' => route('invoice-new.index')],
                    ['label' => __('ใบแจ้งหนี้ทั้งหมด'), 'value' => $invTotal, 'icon' => 'ti-files', 'tone' => 'info', 'notify' => false, 'url' => route('invoice-new.index')],
                ];
                $data['list_title'] = __('ใบแจ้งหนี้ล่าสุด');
                $data['list_empty'] = __('ยังไม่มีรายการใบแจ้งหนี้ในระบบ');
                $data['list_more_url'] = route('invoice-new.index');
                $data['list_more_label'] = __('ดูใบแจ้งหนี้ทั้งหมด');

                foreach ($recentInvoices as $inv) {
                    $st = (string) ($inv->status ?: 'pending');
                    $data['items'][] = [
                        'code' => $inv->invoice_prefix_id ?: ('INV-' . $inv->id),
                        'title' => $inv->customer_name ?: '-',
                        'subtitle' => ($inv->invoice_date ? __('วันที่ออกเอกสาร') . ': ' . btDate($inv->invoice_date, 'd/m/Y') : '-'),
                        'status_label' => __(InvoiceNew::$statuses[$st] ?? $st),
                        'status_tone' => $st === InvoiceNew::STATUS_COMPLETED ? 'success' : 'warning',
                        'updated_at' => btDate($inv->updated_at, 'd/m/Y H:i'),
                        'url' => route('invoice-new.show', encrypt($inv->id)),
                        'action_label' => __('ดูรายละเอียด'),
                    ];
                }
            } elseif ($mode === 'procurement') {
                $prDraft = \App\Models\PurchaseRequest::where('parent_id', $parentId)->where('status', 'draft')->count();
                $prOpen = \App\Models\PurchaseRequest::where('parent_id', $parentId)->whereIn('status', ['pending', 'submitted'])->count();
                $poDraft = \App\Models\PurchaseOrder::where('parent_id', $parentId)->where('status', 'draft')->count();
                $poOpen = \App\Models\PurchaseOrder::where('parent_id', $parentId)->whereIn('status', ['pending', 'submitted'])->count();

                $recentPrs = \App\Models\PurchaseRequest::where('parent_id', $parentId)
                    ->whereIn('status', ['draft', 'pending', 'submitted'])
                    ->orderByDesc('updated_at')->limit(5)->get();
                $recentPos = \App\Models\PurchaseOrder::where('parent_id', $parentId)
                    ->whereIn('status', ['draft', 'pending', 'submitted'])
                    ->orderByDesc('updated_at')->limit(5)->get();

                $data['role_badge'] = __('ฝ่ายจัดซื้อ (Procurement)');
                $data['heading'] = __('สรุปงานจัดซื้อ — ใบขอซื้อ/ใบสั่งซื้อ');
                $data['subheading'] = __('ติดตามเอกสารรอเซ็น/รอส่ง และรายการที่ยังไม่ปิดรอบ');
                $data['quick_actions'] = [
                    ['label' => __('ใบขอซื้อ'), 'url' => route('purchase-request.index'), 'icon' => 'ti-clipboard-list', 'primary' => true],
                    ['label' => __('ใบสั่งซื้อ'), 'url' => route('purchase-order.index'), 'icon' => 'ti-receipt'],
                ];
                $data['cards'] = [
                    ['label' => __('ใบขอซื้อแบบร่าง'), 'value' => $prDraft, 'icon' => 'ti-edit', 'tone' => 'secondary', 'notify' => false, 'url' => route('purchase-request.index')],
                    ['label' => __('ใบขอซื้อรอเซ็น/ส่งแล้ว'), 'value' => $prOpen, 'icon' => 'ti-clipboard-list', 'tone' => 'danger', 'notify' => $prOpen > 0, 'url' => route('purchase-request.index')],
                    ['label' => __('ใบสั่งซื้อแบบร่าง'), 'value' => $poDraft, 'icon' => 'ti-edit', 'tone' => 'secondary', 'notify' => false, 'url' => route('purchase-order.index')],
                    ['label' => __('ใบสั่งซื้อรอเซ็น/ส่งแล้ว'), 'value' => $poOpen, 'icon' => 'ti-receipt', 'tone' => 'warning', 'notify' => $poOpen > 0, 'url' => route('purchase-order.index')],
                ];
                $data['list_title'] = __('เอกสารจัดซื้อค้างดำเนินการล่าสุด');
                $data['list_empty'] = __('ไม่มีใบขอซื้อ/ใบสั่งซื้อค้างในขณะนี้');
                $data['list_more_url'] = route('purchase-request.index');
                $data['list_more_label'] = __('ดูใบขอซื้อทั้งหมด');

                $rows = collect($recentPrs)->map(fn ($r) => (object) [
                    'kind' => 'PR', 'code' => $r->document_no ?: ('PR-' . $r->id),
                    'title' => $r->requester_name ?: '-',
                    'subtitle' => ($r->department ?: '-') . ($r->reference_no ? ' | ref: ' . $r->reference_no : ''),
                    'status' => (string) ($r->status ?: 'draft'),
                    'updated_at' => $r->updated_at,
                    'url' => route('purchase-request.show', encrypt($r->id)),
                ])->merge(collect($recentPos)->map(fn ($r) => (object) [
                    'kind' => 'PO', 'code' => $r->document_no ?: ('PO-' . $r->id),
                    'title' => $r->to ?: '-',
                    'subtitle' => $r->reference_no ? 'ref: ' . $r->reference_no : '',
                    'status' => (string) ($r->status ?: 'draft'),
                    'updated_at' => $r->updated_at,
                    'url' => route('purchase-order.show', encrypt($r->id)),
                ]))
                    ->sortByDesc(fn ($r) => optional($r->updated_at)->getTimestamp())
                    ->take(8);

                foreach ($rows as $r) {
                    $data['items'][] = [
                        'code' => $r->kind . ' ' . $r->code,
                        'title' => $r->title,
                        'subtitle' => $r->subtitle,
                        'status_label' => match ($r->status) {
                            'draft' => __('แบบร่าง'),
                            'pending' => __('รอเอกสารที่เซ็นแล้ว'),
                            'submitted' => __('ส่งแล้ว'),
                            default => $r->status,
                        },
                        'status_tone' => match ($r->status) {
                            'submitted' => 'info',
                            'pending' => 'warning',
                            default => 'secondary',
                        },
                        'updated_at' => btDate($r->updated_at, 'd/m/Y H:i'),
                        'url' => $r->url,
                        'action_label' => __('เปิดดู'),
                    ];
                }
            } elseif ($mode === 'warehouse') {
                $reqPending = StockRequisition::where('parent_id', $parentId)
                    ->whereIn('status', ['pending', 'submitted', 'approved'])
                    ->count();
                $reqDisbursed = StockRequisition::where('parent_id', $parentId)->where('status', 'disbursed')->count();
                $reqDone = StockRequisition::where('parent_id', $parentId)->whereIn('status', ['received', 'recorded', 'completed'])->count();
                $reqTotal = StockRequisition::where('parent_id', $parentId)->count();

                $recentReqs = StockRequisition::where('parent_id', $parentId)
                    ->orderByRaw("CASE WHEN status IN ('pending','submitted','approved') THEN 1 WHEN status = 'disbursed' THEN 2 ELSE 3 END")
                    ->orderByDesc('id')
                    ->limit(8)
                    ->get();

                $data['role_badge'] = __('ฝ่ายคลังอุปกรณ์');
                $data['heading'] = __('สรุปงานคลังและเบิกจ่ายอุปกรณ์');
                $data['subheading'] = __('ติดตามใบเบิกอุปกรณ์รอจัดเตรียมและรอจ่ายให้หน่วยงานใหม่');
                $data['quick_actions'] = [
                    ['label' => __('ใบเบิกอุปกรณ์ทั้งหมด'), 'url' => route('stock-requisition.index'), 'icon' => 'ti-package', 'primary' => true],
                ];
                $data['cards'] = [
                    ['label' => __('ใบเบิกรอดำเนินการ / รอจ่าย'), 'value' => $reqPending, 'icon' => 'ti-package-export', 'tone' => 'danger', 'notify' => $reqPending > 0, 'url' => route('stock-requisition.index')],
                    ['label' => __('จ่ายแล้วรอผู้รับยืนยัน'), 'value' => $reqDisbursed, 'icon' => 'ti-truck-delivery', 'tone' => 'warning', 'notify' => false, 'url' => route('stock-requisition.index')],
                    ['label' => __('เบิกจ่ายเสร็จสิ้น'), 'value' => $reqDone, 'icon' => 'ti-circle-check', 'tone' => 'success', 'notify' => false, 'url' => route('stock-requisition.index')],
                    ['label' => __('ใบเบิกทั้งหมด'), 'value' => $reqTotal, 'icon' => 'ti-list-check', 'tone' => 'info', 'notify' => false, 'url' => route('stock-requisition.index')],
                ];
                $data['list_title'] = __('รายการใบเบิกอุปกรณ์ล่าสุด');
                $data['list_empty'] = __('ยังไม่มีรายการใบเบิกอุปกรณ์ในระบบ');
                $data['list_more_url'] = route('stock-requisition.index');
                $data['list_more_label'] = __('ดูใบเบิกอุปกรณ์ทั้งหมด');

                foreach ($recentReqs as $req) {
                    $st = (string) ($req->status ?: 'pending');
                    $stTone = match ($st) {
                        'received', 'recorded', 'completed' => 'success',
                        'rejected' => 'danger',
                        'disbursed' => 'info',
                        default => 'warning',
                    };
                    $data['items'][] = [
                        'code' => $req->requisition_no ?: ('REQ-' . $req->id),
                        'title' => $req->requester_name ?: '-',
                        'subtitle' => ($req->purpose ?: '-') . ($req->requisition_date ? ' | ' . btDate($req->requisition_date, 'd/m/Y') : ''),
                        'status_label' => $req->statusLabel(),
                        'status_tone' => $stTone,
                        'updated_at' => btDate($req->updated_at, 'd/m/Y H:i'),
                        'url' => route('stock-requisition.show', encrypt($req->id)),
                        'action_label' => __('เปิดใบเบิก'),
                    ];
                }
            } elseif (in_array($mode, ['ceo', 'owner'], true)) {
                $pendingExecQt = Quotation::where('parent_id', $parentId)->where('approval_status', 'pending_executive')->orderByDesc('id')->get();
                $pendingExecCt = SecurityEmploymentContract::where('parent_id', $parentId)->where('executive_approval_status', 'pending_executive')->orderByDesc('id')->get();
                $pendingExecTotal = $pendingExecQt->count() + $pendingExecCt->count();

                $data['role_badge'] = $mode === 'ceo' ? __('ผู้บริหาร') : __('ผู้ดูแลระบบ / เจ้าของกิจการ');
                $data['heading'] = $mode === 'ceo' ? __('รายการรออนุมัติจากผู้บริหาร') : __('ภาพรวมงานรอการอนุมัติ (ฝ่ายการตลาด)');
                $data['subheading'] = __('ใบเสนอราคาและสัญญาจ้างที่ผ่านการตรวจสอบและรอการอนุมัติ');
                $data['quick_actions'] = [
                    ['label' => __('พื้นที่งานระหว่างแผนก'), 'url' => route('marketing.v24.workspace', ['tab' => 'inbox']), 'icon' => 'ti-layout-kanban', 'primary' => true],
                ];
                $data['pending_exec_total'] = $pendingExecTotal;
                $data['list_title'] = __('เอกสารรออนุมัติจากผู้บริหาร');
                $data['list_empty'] = __('ไม่มีเอกสารรออนุมัติจากผู้บริหารในขณะนี้');
                $data['list_more_url'] = route('marketing.v24.workspace', ['tab' => 'inbox']);
                $data['list_more_label'] = __('เปิดพื้นที่งานระหว่างแผนก');

                foreach ($pendingExecQt->take(5) as $qt) {
                    $data['items'][] = [
                        'code' => $qt->quotation_prefix_id ?: ('QT-' . $qt->id),
                        'title' => $qt->customer_name ?: '-',
                        'subtitle' => __('ใบเสนอราคา') . ' | ' . number_format((float) $qt->grand_total, 2) . ' ' . __('บาท'),
                        'status_label' => __('รอผู้บริหารอนุมัติ'),
                        'status_tone' => 'danger',
                        'updated_at' => btDate($qt->updated_at, 'd/m/Y H:i'),
                        'url' => route('marketing.v24.quotation.show', $qt->id),
                        'action_label' => __('พิจารณาอนุมัติ'),
                    ];
                }
                foreach ($pendingExecCt->take(5) as $ct) {
                    $data['items'][] = [
                        'code' => $ct->contract_no ?: ('CT-' . $ct->id),
                        'title' => $ct->employer_company_name ?: '-',
                        'subtitle' => __('สัญญาจ้างรักษาความปลอดภัย') . ' | ' . number_format((float) $ct->total_amount, 2) . ' ' . __('บาท'),
                        'status_label' => __('รอผู้บริหารอนุมัติ'),
                        'status_tone' => 'danger',
                        'updated_at' => btDate($ct->updated_at, 'd/m/Y H:i'),
                        'url' => route('marketing.v24.contract.show', $ct->id),
                        'action_label' => __('พิจารณาอนุมัติ'),
                    ];
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Role dashboard build error: ' . $e->getMessage());
        }

        return $data;
    }

    public function organizationByMonth()
    {
        $start = strtotime(date('Y-01'));
        $end = strtotime(date('Y-12'));

        $currentdate = $start;

        $organization = [];
        while ($currentdate <= $end) {
            $organization['label'][] = date('M-Y', $currentdate);

            $month = date('m', $currentdate);
            $year = date('Y', $currentdate);
            $User = User::where('type', 'owner')->whereMonth('created_at', $month)->whereYear('created_at', $year)->count();
            if (env('APP_MODE') == 'demo') {
                $User = rand(10, 100);
            }
            $organization['data'][] = $User;
            $currentdate = strtotime('+1 month', $currentdate);
        }


        return $organization;
    }

    public function paymentByMonth()
    {
        $start = strtotime(date('Y-01'));
        $end = strtotime(date('Y-12'));

        $currentdate = $start;

        $payment = [];
        while ($currentdate <= $end) {
            $payment['label'][] = date('M-Y', $currentdate);

            $month = date('m', $currentdate);
            $year = date('Y', $currentdate);
            $PackageTransaction = PackageTransaction::whereMonth('created_at', $month)->whereYear('created_at', $year)->sum('amount');
            if (env('APP_MODE') == 'demo') {
                $PackageTransaction = rand(10, 100);
            }
            $payment['data'][] = $PackageTransaction;
            $currentdate = strtotime('+1 month', $currentdate);
        }

        return $payment;
    }

    public function expenseByMonth()
    {
        $start = strtotime(date('Y-01'));
        $end = strtotime(date('Y-12'));

        $currentdate = $start;

        $payment = [];
        while ($currentdate <= $end) {
            $payment['label'][] = date('M-Y', $currentdate);

            $month = date('m', $currentdate);
            $year = date('Y', $currentdate);
            $expense = Expense::where('parent_id', parentId())->whereMonth('date', $month)->whereYear('date', $year)->sum('amount');
            if (env('APP_MODE') == 'demo') {
                $expense = rand(10, 100);
            }
            $payment['expense'][] = $expense;
            $currentdate = strtotime('+1 month', $currentdate);
        }

        return $payment;
    }
}

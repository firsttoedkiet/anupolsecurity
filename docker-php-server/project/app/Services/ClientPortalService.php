<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Client;
use App\Models\Incident;
use App\Models\InvoiceNew;
use App\Models\NoticeBoard;
use App\Models\Receipt;
use App\Models\Scheduling;
use App\Models\SecurityEmploymentContract;
use App\Models\SpotCheck;
use App\Models\User;
use App\Repositories\ClientPortalRepository;
use App\Support\SchedulingAsOf;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class ClientPortalService
{
    public function __construct(
        protected ClientPortalRepository $repository,
        protected ReceiptService $receiptService,
        protected InvoiceNewService $invoiceNewService,
        protected SpotCheckReportService $spotCheckReportService,
        protected ParameterZoneService $parameterZoneService,
        protected ParameterZoneGuardActivityService $parameterZoneGuardActivityService
    ) {
    }

    public function assertClientUser(User $user): void
    {
        if (($user->type ?? '') !== 'client') {
            throw new AuthorizationException(__('Only client accounts can access this resource.'));
        }
    }

    public function buildProfilePayload(User $user): array
    {
        $this->assertClientUser($user);

        $parentId = (int) $user->parent_id;
        $clientRow = $this->repository->findClientRowForUser((int) $user->id, $parentId);

        if ($clientRow !== null) {
            $clientRow->load(['location', 'parameterZone']);
        }

        $baseUrl = rtrim((string) config('app.url'), '/');
        $profileImage = $user->profile
            ? $baseUrl . '/storage/upload/profile/' . $user->profile
            : null;

        $secContracts = $this->repository->publishedSecurityEmploymentContractsForClientUser((int) $user->id, $parentId);

        $contractsPayload = $secContracts->map(function (SecurityEmploymentContract $secContract) use ($parentId) {
            return $this->mapSecurityEmploymentContractForProfile($secContract, $parentId);
        })->values()->all();

        $contractPayload = $contractsPayload[0] ?? null;

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone_number' => $user->phone_number,
                'profile_image' => $profileImage,
            ],
            'client' => $clientRow ? $clientRow->toArray() : null,
            'contracts' => $contractsPayload,
            'contract' => $contractPayload,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapSecurityEmploymentContractForProfile(
        SecurityEmploymentContract $secContract,
        int $parentId
    ): array {
        $secContract->load('employerClientLocation');

        $printTtlMinutes = (int) config('services.client_portal.contract_print_signed_ttl_minutes', 60 * 24 * 7);
        $printUrl = URL::temporarySignedRoute(
            'client-portal.security-employment-contract.print',
            now()->addMinutes(max(1, $printTtlMinutes)),
            ['id' => $secContract->id, 'parent_id' => $parentId]
        );

        return [
            'id' => $secContract->id,
            'type' => 'security_employment',
            'contract_no' => $secContract->contract_no,
            'contract_date' => $secContract->contract_date?->format('Y-m-d'),
            'contract_start_date' => $secContract->contract_start_date?->format('Y-m-d'),
            'contract_end_date' => $secContract->contract_end_date?->format('Y-m-d'),
            'employer_site_label' => $secContract->employer_site_label,
            'status' => $secContract->status,
            'has_html' => false,
            'html' => null,
            'print_url' => $printUrl,
        ];
    }

    /**
     * @return array{from:string,to:string,items:array<int,array<string,mixed>>}
     */
    public function schedulesForRange(User $user, string $fromDate, string $toDate): array
    {
        $this->assertClientUser($user);

        $parentId = (int) $user->parent_id;
        $rows = $this->repository->schedulesForClientInDateRange(
            (int) $user->id,
            $parentId,
            $fromDate,
            $toDate
        );

        $items = [];
        foreach ($rows as $s) {
            $guard = $s->guards;
            $loc = $s->locationes;
            $duty = $s->dutys;

            $items[] = [
                'id' => $s->id,
                'start_date' => $s->start_date,
                'end_date' => $s->end_date,
                'notes' => $s->notes,
                'guard' => $guard ? [
                    'id' => $guard->id,
                    'name' => $guard->name,
                ] : null,
                'location' => $loc ? [
                    'id' => $loc->id,
                    'site_name' => $loc->site_name,
                    'location' => $loc->location,
                ] : null,
                'duty_time' => $duty ? [
                    'id' => $duty->id,
                    'title' => $duty->title,
                ] : null,
            ];
        }

        return [
            'from' => $fromDate,
            'to' => $toDate,
            'items' => $items,
        ];
    }

    /**
     * รายละเอียดตารางเวรรายการเดียว (อ่านอย่างเดียว) — รวมไซต์ รปภ. รูปโปรไฟล์รปภ. แผนที่
     *
     * @return array<string, mixed>|null
     */
    public function scheduleDetail(User $user, int $id): ?array
    {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;

        $s = $this->repository->findSchedulingForClient($id, (int) $user->id, $parentId);
        if ($s === null) {
            return null;
        }

        $baseUrl = rtrim((string) config('app.url'), '/');
        $guard = $s->guards;
        $loc = $s->locationes;
        $duty = $s->dutys;

        $guardProfileUrl = null;
        if ($guard !== null && ! empty($guard->profile)) {
            $path = 'upload/profile/' . $guard->profile;
            if (Storage::disk('public')->exists($path)) {
                $guardProfileUrl = $baseUrl . '/storage/' . $path;
            }
        }

        $lat = $loc !== null && $loc->latitude !== null ? (float) $loc->latitude : null;
        $lng = $loc !== null && $loc->longitude !== null ? (float) $loc->longitude : null;

        // ฝังแผนที่ผ่าน Google Maps (ไม่พึ่ง staticmap ภายนอกที่ DNS ไม่เสถียร)
        $mapEmbedUrl = null;
        if ($lat !== null && $lng !== null) {
            $mapEmbedUrl = sprintf(
                'https://www.google.com/maps?q=%s,%s&z=15&output=embed',
                rawurlencode((string) $lat),
                rawurlencode((string) $lng)
            );
        }

        $openInMapsUrl = null;
        if ($lat !== null && $lng !== null) {
            $openInMapsUrl = 'https://www.google.com/maps?q=' . rawurlencode((string) $lat) . ',' . rawurlencode((string) $lng);
        }

        return [
            'id' => $s->id,
            'start_date' => $s->start_date,
            'end_date' => $s->end_date,
            'notes' => $s->notes,
            'is_replacement' => (bool) ($s->is_replacement ?? false),
            'replacement_assigned_at' => $s->replacement_assigned_at?->toIso8601String(),
            'guard' => $guard ? [
                'id' => $guard->id,
                'name' => $guard->name,
                'phone_number' => $guard->phone_number,
                'profile_image_url' => $guardProfileUrl,
            ] : null,
            'location' => $loc ? [
                'id' => $loc->id,
                'site_name' => $loc->site_name,
                'location' => $loc->location,
                'site_instruction' => $loc->site_instruction,
                'latitude' => $lat,
                'longitude' => $lng,
                'radius' => $loc->radius !== null ? (float) $loc->radius : null,
                'sub_sites' => is_array($loc->sub_sites) ? $loc->sub_sites : [],
            ] : null,
            'duty_time' => $duty ? [
                'id' => $duty->id,
                'title' => $duty->title,
            ] : null,
            'map_embed_url' => $mapEmbedUrl,
            'open_in_maps_url' => $openInMapsUrl,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function invoicesList(User $user): array
    {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;
        $clientUserId = (int) $user->id;

        $rows = $this->invoiceNewService->getList($parentId, $clientUserId);

        return $rows->map(function (InvoiceNew $inv) {
            $totals = $inv->getTotals();
            $ref = $inv->ref_no ?? invoiceNewPrefix() . $inv->invoice_prefix_id;

            return [
                'id' => $inv->id,
                'ref_no' => $ref,
                'book_no' => $inv->book_no,
                'invoice_date' => $inv->invoice_date?->toDateString(),
                'status' => $inv->status,
                'status_label' => InvoiceNew::$statuses[$inv->status] ?? $inv->status,
                'total_amount' => round((float) ($totals['total_amount'] ?? 0), 2),
                'main_site_label' => $inv->main_site_label,
            ];
        })->values()->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function invoiceDetail(User $user, int $id): ?array
    {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;
        $invoice = $this->invoiceNewService->find($id, $parentId);
        if ($invoice === null || (int) $invoice->client_id !== (int) $user->id) {
            return null;
        }

        $invoice->load(['items.children', 'clientLocation']);
        $totals = $invoice->getTotals();
        $baseUrl = rtrim((string) config('app.url'), '/');
        $attachmentUrl = null;
        if (! empty($invoice->attachment)) {
            $path = 'upload/invoice-new/' . $invoice->attachment;
            if (Storage::disk('public')->exists($path)) {
                $attachmentUrl = $baseUrl . '/storage/' . $path;
            }
        }

        $groups = [];
        foreach ($invoice->items as $group) {
            $children = [];
            foreach ($group->children as $child) {
                $children[] = [
                    'description' => $child->description,
                    'quantity' => (float) $child->quantity,
                    'unit_price' => (float) $child->unit_price,
                    'amount' => (float) $child->amount,
                ];
            }
            $groups[] = [
                'description' => $group->description,
                'notes' => $group->notes,
                'is_deduction' => (bool) $group->is_deduction,
                'children' => $children,
            ];
        }

        return [
            'id' => $invoice->id,
            'ref_no' => $invoice->ref_no ?? invoiceNewPrefix() . $invoice->invoice_prefix_id,
            'book_no' => $invoice->book_no,
            'invoice_date' => $invoice->invoice_date?->toDateString(),
            'status' => $invoice->status,
            'status_label' => InvoiceNew::$statuses[$invoice->status] ?? $invoice->status,
            'customer_name' => $invoice->getDisplayCustomerName(),
            'customer_address' => $invoice->getDisplayCustomerAddress(),
            'customer_tax_id' => $invoice->getDisplayCustomerTaxId(),
            'period_start_date' => $invoice->period_start_date?->toDateString(),
            'period_end_date' => $invoice->period_end_date?->toDateString(),
            'main_site_label' => $invoice->main_site_label,
            'totals' => $totals,
            'attachment_url' => $attachmentUrl,
            'line_items' => $groups,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function receiptsList(User $user): array
    {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;
        $clientUserId = (int) $user->id;

        $rows = $this->receiptService->getList($parentId, $clientUserId);

        return $rows->map(function (Receipt $r) {
            $totals = $r->getTotals();

            return [
                'id' => $r->id,
                'ref_no' => $r->ref_no,
                'book_no' => $r->book_no,
                'receipt_date' => $r->receipt_date?->toDateString(),
                'status' => $r->status,
                'status_label' => Receipt::$statuses[$r->status] ?? $r->status,
                'total_amount' => round((float) ($totals['total_amount'] ?? 0), 2),
                'main_site_label' => $r->display_main_site_label,
            ];
        })->values()->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function receiptDetail(User $user, int $id): ?array
    {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;
        $receipt = $this->receiptService->find($id, $parentId);
        if ($receipt === null || (int) $receipt->client_id !== (int) $user->id) {
            return null;
        }

        $receipt->load(['items.children', 'clientLocation', 'invoiceNew.clientLocation']);
        $totals = $receipt->getTotals();
        $baseUrl = rtrim((string) config('app.url'), '/');
        $attachmentUrl = null;
        if (! empty($receipt->attachment)) {
            $path = 'upload/receipt/' . $receipt->attachment;
            if (Storage::disk('public')->exists($path)) {
                $attachmentUrl = $baseUrl . '/storage/' . $path;
            }
        }

        $groups = [];
        foreach ($receipt->items as $group) {
            $children = [];
            foreach ($group->children as $child) {
                $children[] = [
                    'description' => $child->description,
                    'quantity' => (float) $child->quantity,
                    'unit_price' => (float) $child->unit_price,
                    'amount' => (float) $child->amount,
                ];
            }
            $groups[] = [
                'description' => $group->description,
                'notes' => $group->notes,
                'is_deduction' => (bool) $group->is_deduction,
                'children' => $children,
            ];
        }

        return [
            'id' => $receipt->id,
            'ref_no' => $receipt->ref_no,
            'book_no' => $receipt->book_no,
            'receipt_date' => $receipt->receipt_date?->toDateString(),
            'status' => $receipt->status,
            'status_label' => Receipt::$statuses[$receipt->status] ?? $receipt->status,
            'customer_name' => $receipt->customer_name,
            'customer_address' => $receipt->customer_address,
            'customer_tax_id' => $receipt->customer_tax_id,
            'period_start_date' => $receipt->period_start_date?->toDateString(),
            'period_end_date' => $receipt->period_end_date?->toDateString(),
            'source_invoice_text' => $receipt->getSourceInvoiceReferenceText(),
            'main_site_label' => $receipt->display_main_site_label,
            'totals' => $totals,
            'attachment_url' => $attachmentUrl,
            'line_items' => $groups,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardSummary(User $user): array
    {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;
        $uid = (int) $user->id;
        $today = Carbon::today()->toDateString();

        $totalIncidents = Incident::where('parent_id', $parentId)
            ->where('client_id', $uid)
            ->count();

        $todaySchedules = Scheduling::where('parent_id', $parentId)
            ->where('client', $uid)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->count();

        $pendingInvoices = InvoiceNew::where('parent_id', $parentId)
            ->where('client_id', $uid)
            ->where('status', InvoiceNew::STATUS_PENDING)
            ->count();

        $pendingReceipts = Receipt::where('parent_id', $parentId)
            ->where('client_id', $uid)
            ->where('status', Receipt::STATUS_PENDING)
            ->count();

        return [
            'total_incidents' => $totalIncidents,
            'today_schedules' => $todaySchedules,
            'pending_invoices' => $pendingInvoices,
            'pending_receipts' => $pendingReceipts,
        ];
    }

    /**
     * @return LengthAwarePaginator<int, Incident>
     */
    public function incidentsPaginator(User $user, int $perPage): LengthAwarePaginator
    {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;

        return Incident::query()
            ->where('parent_id', $parentId)
            ->where('client_id', (int) $user->id)
            ->with(['guards:id,name'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, pagination: array<string, mixed>}
     */
    public function incidentsListPayload(User $user, int $perPage): array
    {
        $paginator = $this->incidentsPaginator($user, $perPage);
        $items = [];
        foreach ($paginator->items() as $incident) {
            $items[] = [
                'id' => $incident->id,
                'name' => $incident->name,
                'incident_no' => $incident->incident_no,
                'date_time' => $incident->date_time,
                'severity' => $incident->severity ?? 'general',
                'incident_location' => $incident->incident_location,
                'guard' => $incident->guards
                    ? ['id' => $incident->guards->id, 'name' => $incident->guards->name]
                    : null,
            ];
        }

        return [
            'items' => $items,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'total_pages' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function incidentDetail(User $user, int $id): ?array
    {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;

        $incident = Incident::query()
            ->where('id', $id)
            ->where('parent_id', $parentId)
            ->where('client_id', (int) $user->id)
            ->with(['guards:id,name'])
            ->first();

        if ($incident === null) {
            return null;
        }

        $baseUrl = rtrim((string) config('app.url'), '/');
        $photoUrls = [];
        if (! empty($incident->incident_photos)) {
            $names = json_decode($incident->incident_photos, true);
            if (is_array($names)) {
                foreach ($names as $name) {
                    $path = 'upload/incident/' . $name;
                    if (Storage::disk('public')->exists($path)) {
                        $photoUrls[] = $baseUrl . '/storage/' . $path;
                    }
                }
            }
        }

        return [
            'id' => $incident->id,
            'name' => $incident->name,
            'incident_no' => $incident->incident_no,
            'date_time' => $incident->date_time,
            'severity' => $incident->severity ?? 'general',
            'incident_location' => $incident->incident_location,
            'incident_occurred_reason' => $incident->incident_occurred_reason,
            'incident_occurred_place' => $incident->incident_occurred_place,
            'injury_or_damage_note' => $incident->injury_or_damage_note,
            'guard' => $incident->guards ? ['id' => $incident->guards->id, 'name' => $incident->guards->name] : null,
            'reporter_institution_name' => $incident->reporter_institution_name,
            'reporter_phone_number' => $incident->reporter_phone_number,
            'photo_urls' => $photoUrls,
        ];
    }

    /**
     * ประกาศใน tenant เดียวกัน (parent_id) — ลูกค้าเห็นชุดเดียวกับรปภ. ใน tenant
     *
     * @return array{notes: array<int, array<string, mixed>>, pagination: array<string, mixed>}
     */
    public function notesIndex(User $user, ?string $type, int $perPage): array
    {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;

        $query = NoticeBoard::where('parent_id', $parentId)->orderByDesc('id');
        if ($type !== null && $type !== '') {
            $query->where('type', $type);
        }

        $paginated = $query->paginate(min($perPage, 50));

        $notes = collect($paginated->items())->map(fn (NoticeBoard $note) => $this->formatNoticeBoardNote($note))->values()->all();

        return [
            'notes' => $notes,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'total_pages' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function noteShow(User $user, int $id): ?array
    {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;

        $note = NoticeBoard::where('id', $id)->where('parent_id', $parentId)->first();

        if ($note === null) {
            return null;
        }

        return $this->formatNoticeBoardNote($note);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatNoticeBoardNote(NoticeBoard $note): array
    {
        $attachmentUrl = null;
        if (! empty($note->attachment)) {
            $path = 'upload/applicant/attachment/' . $note->attachment;
            if (Storage::disk('public')->exists($path)) {
                $attachmentUrl = asset('storage/' . $path);
            }
        }

        $imageUrl = null;
        if (! empty($note->thumbnail)) {
            $path = 'upload/applicant/thumbnail/' . $note->thumbnail;
            if (Storage::disk('public')->exists($path)) {
                $imageUrl = asset('storage/' . $path);
            }
        }

        return [
            'id' => $note->id,
            'title' => $note->title,
            'type' => $note->type ?? NoticeBoard::TYPE_ANNOUNCEMENT,
            'type_label' => NoticeBoard::typeLabels()[$note->type ?? ''] ?? ($note->type ?? ''),
            'description' => $note->description,
            'attachment_url' => $attachmentUrl,
            'image_url' => $imageUrl,
            'created_at' => $note->created_at?->toISOString(),
            'updated_at' => $note->updated_at?->toISOString(),
        ];
    }

    /**
     * ไซต์ที่ลูกค้าเกี่ยวข้อง (สอดคล้อง SpotCheckReportController สำหรับ type client)
     *
     * @return array<int, int>
     */
    public function clientLocationIdsForClientUser(User $user): array
    {
        $this->assertClientUser($user);
        $client = Client::where('user_id', $user->id)->first();
        if ($client === null) {
            return [];
        }

        return $client->location()->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /**
     * สรุปการตรวจจุดตามไซต์ + วันที่ปฏิทิน (รวมทุกยามที่ไซต์นั้นในวันนั้น)
     *
     * @return array<int, array<string, mixed>>
     */
    public function spotChecksSiteDaySummaries(
        User $user,
        ?string $dateFrom,
        ?string $dateTo,
        ?int $guardId,
        ?string $status
    ): array {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;
        $locationIds = $this->clientLocationIdsForClientUser($user);

        $filters = [
            'parent_id' => $parentId,
            'location_ids' => $locationIds,
        ];
        if ($dateFrom !== null && $dateFrom !== '') {
            $filters['date_from'] = $dateFrom;
        }
        if ($dateTo !== null && $dateTo !== '') {
            $filters['date_to'] = $dateTo;
        }
        if ($guardId !== null && $guardId > 0) {
            $filters['guard_id'] = $guardId;
        }
        if ($status !== null && $status !== '') {
            $filters['status'] = $status;
        }

        return $this->spotCheckReportService->getSiteDaySummaries($filters)
            ->map(fn (array $row): array => [
                'client_location_id' => (int) $row['client_location_id'],
                'date' => $row['date'],
                'date_display' => $row['date_display'],
                'site_name' => $row['site_name'],
                'client_name' => $row['client_name'],
                'total_points_on_site' => (int) $row['total_points_on_site'],
                'distinct_points_checked' => (int) $row['distinct_points_checked'],
                'total_records' => (int) $row['total_records'],
                'guard_names' => $row['guard_names'],
                'guard_count' => (int) $row['guard_count'],
                'has_abnormal' => (bool) $row['has_abnormal'],
                'time_range_display' => $row['time_range_display'],
                'max_round_count' => (int) ($row['max_round_count'] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * ไซต์ + วันเดียว: สรุป + ไทม์ไลน์การบันทึก (ทุกยาม)
     *
     * @return array<string, mixed>|null
     */
    public function spotCheckSiteDayDetail(
        User $user,
        int $clientLocationId,
        string $date,
        ?string $status,
        int $page
    ): ?array {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;
        $allowed = $this->clientLocationIdsForClientUser($user);
        if (! in_array($clientLocationId, $allowed, true)) {
            return null;
        }

        $filters = [
            'parent_id' => $parentId,
            'location_ids' => [$clientLocationId],
            'date_from' => $date,
            'date_to' => $date,
        ];
        if ($status !== null && $status !== '') {
            $filters['status'] = $status;
        }

        $summary = $this->spotCheckReportService->getSiteDaySummaries($filters)->first();
        if ($summary === null) {
            return null;
        }

        $perPage = (int) config('spot_check.timeline_per_page', 15);
        $timelinePaginator = $this->spotCheckReportService->paginateTimelineForSiteDay($filters, $perPage, $page);

        $roundById = $this->spotCheckReportService->getRoundNumbersBySpotCheckIdForFilters($filters);

        $items = [];
        foreach ($timelinePaginator->items() as $sc) {
            if ($sc instanceof SpotCheck) {
                $rid = (int) $sc->id;
                $items[] = $this->serializeSpotCheckTimelineRow($sc, $roundById[$rid] ?? null);
            }
        }

        return [
            'summary' => [
                'client_location_id' => (int) $summary['client_location_id'],
                'date' => $summary['date'],
                'date_display' => $summary['date_display'],
                'site_name' => $summary['site_name'],
                'client_name' => $summary['client_name'],
                'total_points_on_site' => (int) $summary['total_points_on_site'],
                'distinct_points_checked' => (int) $summary['distinct_points_checked'],
                'total_records' => (int) $summary['total_records'],
                'guard_names' => $summary['guard_names'],
                'guard_count' => (int) $summary['guard_count'],
                'has_abnormal' => (bool) $summary['has_abnormal'],
                'time_range_display' => $summary['time_range_display'],
                'max_round_count' => (int) ($summary['max_round_count'] ?? 0),
            ],
            'timeline' => [
                'items' => $items,
                'current_page' => $timelinePaginator->currentPage(),
                'last_page' => $timelinePaginator->lastPage(),
                'per_page' => $timelinePaginator->perPage(),
                'total' => $timelinePaginator->total(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSpotCheckTimelineRow(SpotCheck $sc, ?int $roundNumber = null): array
    {
        return array_merge($this->serializeSpotCheckRow($sc), [
            'guard_name' => $sc->guardUser?->name ?? '-',
            'sub_site_name' => $this->subSiteLabelForSpotCheck($sc),
            'sub_site_index' => (int) $sc->sub_site_index,
            'round_number' => $roundNumber,
        ]);
    }

    private function subSiteLabelForSpotCheck(SpotCheck $sc): string
    {
        $loc = $sc->clientLocation;
        $idx = (int) $sc->sub_site_index;
        if ($loc === null) {
            return __('Point no').' '.($idx + 1);
        }
        $subSites = is_array($loc->sub_sites) ? $loc->sub_sites : [];
        $sub = $subSites[$idx] ?? null;
        $name = is_array($sub) ? (string) ($sub['sub_site_name'] ?? '') : '';

        return $name !== '' ? $name : __('Point no').' '.($idx + 1);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSpotCheckRow(SpotCheck $sc): array
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $photoUrl = null;
        if (! empty($sc->photo)) {
            $path = 'upload/spot-check/' . $sc->photo;
            if (Storage::disk('public')->exists($path)) {
                $photoUrl = $baseUrl . '/storage/' . $path;
            }
        }

        return [
            'id' => $sc->id,
            'status' => $sc->status ?? SpotCheck::STATUS_NORMAL,
            'notes' => $sc->notes,
            'checked_at' => $sc->checked_at?->toIso8601String(),
            'photo_url' => $photoUrl,
        ];
    }

    /**
     * รายการ attendance ของลูกค้า (อ่านอย่างเดียว)
     *
     * @return array<int, array<string, mixed>>
     */
    public function attendancesList(User $user, ?string $dateFrom, ?string $dateTo, ?int $guardId): array
    {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;
        $uid = (int) $user->id;

        $q = DB::table('attendances')
            ->select(
                'attendances.id',
                'attendances.date',
                'attendances.start_time',
                'attendances.end_time',
                'user_guards.name as guard_name',
                'client_locations.site_name',
                'client_locations.location as location_label'
            )
            ->leftJoin('users as user_guards', 'user_guards.id', '=', 'attendances.guard_id')
            ->leftJoin('client_locations', 'attendances.location', '=', 'client_locations.id')
            ->where('attendances.parent_id', $parentId)
            ->where('attendances.client', $uid);

        if ($dateFrom !== null && $dateFrom !== '') {
            $q->whereDate('attendances.date', '>=', $dateFrom);
        }
        if ($dateTo !== null && $dateTo !== '') {
            $q->whereDate('attendances.date', '<=', $dateTo);
        }
        if ($guardId !== null && $guardId > 0) {
            $q->where('attendances.guard_id', $guardId);
        }

        $rows = $q->orderByDesc('attendances.id')->get();

        return $rows->map(function ($r) {
            $site = $r->site_name ?? $r->location_label;

            return [
                'id' => (int) $r->id,
                'date' => $r->date,
                'start_time' => $r->start_time,
                'end_time' => $r->end_time,
                'guard_name' => $r->guard_name,
                'site_name' => $site,
            ];
        })->values()->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function attendanceDetail(User $user, int $id): ?array
    {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;

        $attendance = Attendance::query()
            ->where('id', $id)
            ->where('parent_id', $parentId)
            ->where('client', (int) $user->id)
            ->with(['guards:id,name', 'locationes'])
            ->first();

        if ($attendance === null) {
            return null;
        }

        $baseUrl = rtrim((string) config('app.url'), '/');
        $checkInPhotoUrl = null;
        $checkOutPhotoUrl = null;
        if (! empty($attendance->check_in_photo)) {
            $path = 'upload/attendance/' . $attendance->check_in_photo;
            if (Storage::disk('public')->exists($path)) {
                $checkInPhotoUrl = $baseUrl . '/storage/' . $path;
            }
        }
        if (! empty($attendance->check_out_photo)) {
            $path = 'upload/attendance/' . $attendance->check_out_photo;
            if (Storage::disk('public')->exists($path)) {
                $checkOutPhotoUrl = $baseUrl . '/storage/' . $path;
            }
        }

        $loc = $attendance->locationes;

        return [
            'id' => $attendance->id,
            'date' => $attendance->date,
            'start_time' => $attendance->start_time,
            'end_time' => $attendance->end_time,
            'notes' => $attendance->notes,
            'late_fine' => $attendance->late_fine,
            'guard' => $attendance->guards
                ? ['id' => $attendance->guards->id, 'name' => $attendance->guards->name]
                : null,
            'location' => $loc ? [
                'id' => $loc->id,
                'site_name' => $loc->site_name ?? null,
                'location' => $loc->location ?? null,
            ] : null,
            'check_in_latitude' => $attendance->check_in_latitude,
            'check_in_longitude' => $attendance->check_in_longitude,
            'check_out_latitude' => $attendance->check_out_latitude,
            'check_out_longitude' => $attendance->check_out_longitude,
            'check_in_photo_url' => $checkInPhotoUrl,
            'check_out_photo_url' => $checkOutPhotoUrl,
        ];
    }

    /**
     * ภาพรวมไซต์และ รปภ. ที่มอบหมาย — ขอบเขตเฉพาะบัญชีลูกค้าที่ล็อกอิน
     *
     * @param  bool  $collapseSchedulingsToOnePerGuard  ถ้า true แสดงเพียงแถวเดียวต่อ รปภ. สอดคล้องหน้าจอ; ถ้า false ส่งออกทุกรายการมอบหมาย
     * @return array<string, mixed>
     */
    public function overviewIndex(User $user, ?string $assignmentDateInput, bool $collapseSchedulingsToOnePerGuard = true): array
    {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;
        $assignmentViewDate = $this->parameterZoneService->resolveAssignmentViewDate($assignmentDateInput);

        $clientUser = User::query()
            ->where('id', (int) $user->id)
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->with([
                'clients.parameterZone',
                'clients.location' => static function ($q): void {
                    $q->orderBy('id');
                },
                'schedulingsAsClient' => static function ($q) use ($parentId): void {
                    $q->where('parent_id', $parentId)
                        ->with(['guards:id,name,profile,email,phone_number', 'locationes:id,site_name,location', 'dutys:id,title'])
                        ->orderByDesc('start_date')
                        ->orderByDesc('id');
                },
            ])
            ->first();

        if ($clientUser === null) {
            throw new AuthorizationException(__('Not found.'));
        }

        if ($collapseSchedulingsToOnePerGuard) {
            $this->parameterZoneService->applyClientPortalSchedulingFilter($clientUser, $assignmentViewDate);
        }

        $baseUrl = rtrim((string) config('app.url'), '/');
        $clientRow = $clientUser->clients;
        $zone = $clientRow?->parameterZone;

        $sites = [];
        if ($clientRow?->location) {
            foreach ($clientRow->location as $loc) {
                $instr = (string) ($loc->site_instruction ?? '');
                $sites[] = [
                    'id' => (int) $loc->id,
                    'site_name' => $loc->site_name,
                    'location' => $loc->location,
                    'site_instruction_preview' => $instr !== '' ? Str::limit(strip_tags($instr), 120) : null,
                ];
            }
        }

        $assigned = [];
        foreach ($clientUser->schedulingsAsClient as $sch) {
            $g = $sch->guards;
            $guardProfileUrl = null;
            if ($g !== null && ! empty($g->profile)) {
                $path = 'upload/profile/' . $g->profile;
                if (Storage::disk('public')->exists($path)) {
                    $guardProfileUrl = $baseUrl . '/storage/' . $path;
                }
            }
            $loc = $sch->locationes;
            $status = SchedulingAsOf::status($sch, $assignmentViewDate);
            $assigned[] = [
                'scheduling_id' => (int) $sch->id,
                'guard' => $g ? [
                    'id' => (int) $g->id,
                    'name' => $g->name,
                    'email' => $g->email,
                    'phone_number' => $g->phone_number,
                    'profile_image_url' => $guardProfileUrl,
                ] : null,
                'location' => $loc ? [
                    'id' => (int) $loc->id,
                    'site_name' => $loc->site_name,
                    'location' => $loc->location,
                ] : null,
                'duty_time' => $sch->dutys ? [
                    'id' => (int) $sch->dutys->id,
                    'title' => $sch->dutys->title,
                ] : null,
                'start_date' => $sch->start_date,
                'end_date' => $sch->end_date,
                'notes' => $sch->notes,
                'assignment_status' => $status,
            ];
        }

        $monthStart = Carbon::parse($assignmentViewDate)->startOfMonth()->toDateString();
        $monthEnd = Carbon::parse($assignmentViewDate)->endOfMonth()->toDateString();

        $profileImage = $clientUser->profile
            ? $baseUrl . '/storage/upload/profile/' . $clientUser->profile
            : null;

        return [
            'assignment_view_date' => $assignmentViewDate,
            'guard_activity_date_from' => $monthStart,
            'guard_activity_date_to' => $monthEnd,
            'user' => [
                'id' => $clientUser->id,
                'name' => $clientUser->name,
                'email' => $clientUser->email,
                'phone_number' => $clientUser->phone_number,
                'profile_image' => $profileImage,
            ],
            'parameter_zone' => $zone ? [
                'id' => (int) $zone->id,
                'name' => $zone->name,
            ] : null,
            'client' => $clientRow ? $clientRow->toArray() : null,
            'sites' => $sites,
            'assigned_officers' => $assigned,
        ];
    }

    /**
     * รายละเอียดไซต์สำหรับส่งออก Excel (รายการเต็มต่อชีต ตาม config client.portal_export_per_page)
     *
     * @return array<string, mixed>|null
     */
    public function locationDetailPayloadForExcel(User $user, int $locationId, ?string $dateFrom, ?string $dateTo): ?array
    {
        $limit = (int) config('client.portal_export_per_page', 50000);
        $limit = max(1, min($limit, 50000));
        $data = $this->locationDetailForPortal($user, $locationId, 1, 1, 1, $dateFrom, $dateTo, $limit);
        if ($data === null) {
            return null;
        }
        $data['export_client'] = [
            'name' => $user->name,
            'email' => $user->email,
            'phone_number' => $user->phone_number,
        ];

        return $data;
    }

    /**
     * กิจกรรม รปภ. ต่อลูกค้า (รปภ. + ลูกค้า ต้องสอดคล้องการมอบหมาย)
     *
     * @return array<string, mixed>|null
     */
    public function guardActivityForPortal(
        User $user,
        int $guardId,
        ?string $dateFrom,
        ?string $dateTo,
        int $schedPage,
        int $attPage,
        int $spotPage
    ): ?array {
        $this->assertClientUser($user);
        if ($guardId < 1) {
            throw new AuthorizationException(__('Invalid request.'));
        }
        $parentId = (int) $user->parent_id;
        $clientUserId = (int) $user->id;
        $perPage = max(1, (int) config('client.index_per_page', 15));

        $guard = User::query()
            ->where('parent_id', $parentId)
            ->where('id', $guardId)
            ->first(['id', 'name', 'email', 'phone_number', 'profile', 'type']);
        if ($guard === null) {
            return null;
        }

        $req = request();
        if ($req !== null) {
            $req->merge([
                'ga_scheduling_page' => max(1, $schedPage),
                'ga_attendance_page' => max(1, $attPage),
                'ga_spot_page' => max(1, $spotPage),
            ]);
        }

        $schedulings = $this->parameterZoneGuardActivityService->paginateSchedulingsForGuardClient(
            $parentId,
            $guardId,
            $clientUserId,
            $dateFrom,
            $dateTo,
            $perPage
        );
        $attendances = $this->parameterZoneGuardActivityService->paginateAttendanceRows(
            $parentId,
            $guardId,
            $clientUserId,
            $dateFrom,
            $dateTo,
            $perPage
        );
        $spotGroups = $this->parameterZoneGuardActivityService->paginateSpotGroupedForGuardClient(
            $parentId,
            $guardId,
            $clientUserId,
            $dateFrom,
            $dateTo,
            $perPage
        );

        $schedulingStatusAsOf = Carbon::now($this->resolveAppTimezone())->format('Y-m-d');

        $schedulingRows = [];
        foreach ($schedulings->items() as $sch) {
            if (! $sch instanceof Scheduling) {
                continue;
            }
            $asOf = SchedulingAsOf::status($sch, $schedulingStatusAsOf);
            $loc = $sch->locationes;
            $locLabel = $loc
                ? ($loc->site_name ?: $loc->location ?: '—')
                : '—';
            $schedulingRows[] = [
                'id' => (int) $sch->id,
                'client_location' => $locLabel,
                'duty_time' => $sch->dutys?->title,
                'start_date' => $sch->start_date,
                'end_date' => $sch->end_date,
                'assignment_status' => $asOf,
                'notes' => $sch->notes,
            ];
        }

        $attRows = [];
        foreach ($attendances->items() as $att) {
            if (! $att instanceof Attendance) {
                continue;
            }
            $attRows[] = [
                'id' => (int) $att->id,
                'client_location' => $att->locationes?->location ?? '—',
                'date' => $att->date,
                'start_time' => $att->start_time,
                'end_time' => $att->end_time,
            ];
        }

        $baseUrl = rtrim((string) config('app.url'), '/');
        $clientUserModel = User::query()
            ->where('parent_id', $parentId)
            ->where('id', $clientUserId)
            ->first(['id', 'name', 'email', 'phone_number', 'profile']);

        $guardAvatar = $this->profileImageUrlForUser($guard, $baseUrl);
        $clientAvatar = $this->profileImageUrlForUser($clientUserModel, $baseUrl);

        $spotItems = $spotGroups->items();
        $spotOut = is_array($spotItems) ? $this->formatSpotCheckGroupsForApi(collect($spotItems)) : [];

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'scheduling_status_as_of' => $schedulingStatusAsOf,
            'guard' => $guard ? [
                'id' => (int) $guard->id,
                'name' => $guard->name,
                'email' => $guard->email,
                'phone_number' => $guard->phone_number,
                'profile_image_url' => $guardAvatar,
            ] : null,
            'client_user' => $clientUserModel ? [
                'id' => (int) $clientUserModel->id,
                'name' => $clientUserModel->name,
                'email' => $clientUserModel->email,
                'phone_number' => $clientUserModel->phone_number,
                'profile_image_url' => $clientAvatar,
            ] : null,
            'schedulings' => [
                'items' => $schedulingRows,
                'pagination' => $this->lengthAwarePaginatorMeta($schedulings),
            ],
            'attendances' => [
                'items' => $attRows,
                'pagination' => $this->lengthAwarePaginatorMeta($attendances),
            ],
            'spot_check_groups' => [
                'items' => $spotOut,
                'pagination' => $this->lengthAwarePaginatorMeta($spotGroups),
            ],
        ];
    }

    /**
     * รายละเอียดไซต์ — เฉพาะไซต์ของลูกค้าที่ล็อกอิน
     *
     * @return array<string, mixed>|null
     */
    public function locationDetailForPortal(
        User $user,
        int $locationId,
        int $subSitesPage,
        int $attendancePage,
        int $spotPage,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?int $listPageSizeOverride = null
    ): ?array {
        $this->assertClientUser($user);
        $parentId = (int) $user->parent_id;
        $req = request();
        if ($req !== null) {
            $req->merge([
                'sub_sites_page' => max(1, $subSitesPage),
                'attendance_page' => max(1, $attendancePage),
                'spot_page' => max(1, $spotPage),
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ]);
        }
        $listLimit = $listPageSizeOverride !== null
            ? max(1, min($listPageSizeOverride, 50000))
            : null;

        $data = $this->parameterZoneService->getClientLocationDetailViewData(
            $locationId,
            $parentId,
            true,
            true,
            $dateFrom,
            $dateTo,
            $listLimit
        );
        if ($data === null) {
            return null;
        }
        if ((int) ($data['clientUser']?->id) !== (int) $user->id) {
            return null;
        }

        $location = $data['location'];
        $subPaginator = $data['subSitesPaginator'];
        $attPaginator = $data['locationAttendances'];
        $spotPaginator = $data['locationSpotChecks'];
        $subSitesAll = is_array($location->sub_sites) ? $location->sub_sites : [];

        $attItems = [];
        foreach ($attPaginator->items() as $att) {
            if (! $att instanceof Attendance) {
                continue;
            }
            $inMap =
                $att->check_in_latitude && $att->check_in_longitude
                    ? 'https://www.google.com/maps?q=' . rawurlencode($att->check_in_latitude . ',' . $att->check_in_longitude)
                    : null;
            $outMap =
                $att->check_out_latitude && $att->check_out_longitude
                    ? 'https://www.google.com/maps?q=' . rawurlencode($att->check_out_latitude . ',' . $att->check_out_longitude)
                    : null;
            $attItems[] = [
                'id' => (int) $att->id,
                'guard_name' => $att->guards?->name,
                'date' => $att->date,
                'start_time' => $att->start_time,
                'end_time' => $att->end_time,
                'check_in_map_url' => $inMap,
                'check_out_map_url' => $outMap,
            ];
        }

        $scItems = [];
        foreach ($spotPaginator->items() as $sc) {
            if (! $sc instanceof SpotCheck) {
                continue;
            }
            $subIdx = (int) ($sc->sub_site_index ?? 0);
            $subName = $subSitesAll[$subIdx]['sub_site_name'] ?? null;
            $checkpointLabel = $subName !== null && trim((string) $subName) !== ''
                ? trim((string) $subName)
                : __('Point no') . ' ' . ($subIdx + 1);
            $scItems[] = [
                'id' => (int) $sc->id,
                'guard_name' => $sc->guardUser?->name,
                'checked_at' => $sc->checked_at?->toIso8601String(),
                'checkpoint_label' => $checkpointLabel,
                'status' => $sc->status ?? SpotCheck::STATUS_NORMAL,
                'notes' => $sc->notes,
                'navigate' => [
                    'guard_id' => (int) $sc->guard_id,
                    'client_location_id' => (int) $sc->client_location_id,
                    'date' => $sc->checked_at?->toDateString(),
                ],
            ];
        }

        $subRows = [];
        foreach ($subPaginator->items() as $sub) {
            if (! is_array($sub)) {
                continue;
            }
            $sLat = isset($sub['latitude']) && $sub['latitude'] !== '' && $sub['latitude'] !== null
                ? (string) $sub['latitude']
                : null;
            $sLng = isset($sub['longitude']) && $sub['longitude'] !== '' && $sub['longitude'] !== null
                ? (string) $sub['longitude']
                : null;
            $sMap = $sLat !== null && $sLng !== null
                ? 'https://www.google.com/maps?q=' . rawurlencode($sLat . ',' . $sLng)
                : null;
            $sInstr = (string) ($sub['site_instruction'] ?? '');
            $subRows[] = [
                'sub_site_name' => trim((string) ($sub['sub_site_name'] ?? '')) ?: null,
                'site_instruction' => $sInstr !== '' ? $sInstr : null,
                'latitude' => $sLat,
                'longitude' => $sLng,
                'radius' => $sub['radius'] ?? null,
                'map_url' => $sMap,
            ];
        }

        $mainLat = $location->latitude !== null && $location->latitude !== '' ? (string) $location->latitude : null;
        $mainLng = $location->longitude !== null && $location->longitude !== '' ? (string) $location->longitude : null;

        $pz = $data['parameterZone'];

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'location' => [
                'id' => (int) $location->id,
                'site_name' => $location->site_name,
                'location' => $location->location,
                'site_instruction' => $location->site_instruction,
                'latitude' => $mainLat,
                'longitude' => $mainLng,
                'radius' => $location->radius,
                'map_url' => $mainLat !== null && $mainLng !== null
                    ? 'https://www.google.com/maps?q=' . rawurlencode($mainLat . ',' . $mainLng)
                    : null,
            ],
            'parameter_zone' => $pz ? [
                'id' => (int) $pz->id,
                'name' => $pz->name,
            ] : null,
            'map_pins' => $data['clientMapPins'] ?? [],
            'sub_sites' => [
                'items' => $subRows,
                'pagination' => $this->lengthAwarePaginatorMeta($subPaginator),
            ],
            'attendances' => [
                'items' => $attItems,
                'pagination' => $this->lengthAwarePaginatorMeta($attPaginator),
            ],
            'spot_checks' => [
                'items' => $scItems,
                'pagination' => $this->lengthAwarePaginatorMeta($spotPaginator),
            ],
        ];
    }

    private function resolveAppTimezone(): string
    {
        $tz = config('app.timezone');

        return is_string($tz) && $tz !== '' ? $tz : 'UTC';
    }

    private function lengthAwarePaginatorMeta(\Illuminate\Contracts\Pagination\LengthAwarePaginator $p): array
    {
        return [
            'current_page' => $p->currentPage(),
            'last_page' => $p->lastPage(),
            'per_page' => $p->perPage(),
            'total' => $p->total(),
        ];
    }

    private function profileImageUrlForUser(?User $u, string $baseUrl): ?string
    {
        if ($u === null || empty($u->profile)) {
            return null;
        }
        $path = 'upload/profile/' . $u->profile;
        if (Storage::disk('public')->exists($path)) {
            return $baseUrl . '/storage/' . $path;
        }

        return null;
    }
}

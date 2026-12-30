<?php

namespace App\Services;

use App\Models\GeneralSetting;
use App\Models\LineMessageLog;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\RoleDelegation;
use App\Models\SecurityEmploymentContract;
use App\Models\StockRequisition;
use App\Models\User;
use App\Services\Marketing\UserNotificationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback #30: แจ้งผู้บริหารทาง LINE เฉพาะเรื่องที่ต้องตัดสินใจ
 * เป็นช่องทางเสริม กระดิ่งในระบบส่งแยกจากที่เดิมเสมอ การส่ง LINE ไม่สำเร็จจึงไม่ทำให้เอกสารตกหล่น
 */
class ExecutiveLineAlertService
{
    public const QUOTATION = 'executive_quotation';
    public const URGENT_SIGN = 'executive_urgent_sign';
    public const PROCUREMENT = 'executive_procurement';
    public const DIGEST = 'executive_digest';

    /** เหตุการณ์ => เปิดเป็นค่าเริ่มต้นหรือไม่ */
    public const EVENTS = [self::QUOTATION => true, self::URGENT_SIGN => true, self::PROCUREMENT => true, self::DIGEST => false];

    private const DEDUPE_MINUTES = 60;

    public function __construct(private readonly LineMessagingService $line, private readonly UserNotificationService $notifications)
    {
    }

    public function notifyQuotationExceedingThreshold(Quotation $quotation, ?float $threshold = null): void
    {
        $threshold ??= $quotation->approvalThresholdAmount();
        $total = (float) $quotation->grand_total;
        $over = $threshold > 0 && $total > $threshold;
        $this->notify((int) $quotation->parent_id, self::QUOTATION, 'quotations', (int) $quotation->id, [
            $over ? '[ด่วน] ใบเสนอราคาเกินวงเงินรอผู้บริหารอนุมัติ' : '[ด่วน] ใบเสนอราคารอผู้บริหารอนุมัติ',
            'เลขที่: ' . $quotation->quotation_prefix_id,
            'ลูกค้า: ' . ($quotation->customer_name ?: '-'),
            'ยอดรวม: ' . $this->baht($total) . ($over ? ' (วงเงิน ' . $this->baht($threshold) . ')' : ''),
        ], route('marketing.v24.quotation.show', $quotation->id));
    }

    public function notifyContractPendingSignature(SecurityEmploymentContract $contract): void
    {
        $this->notify((int) $contract->parent_id, self::URGENT_SIGN, 'security_employment_contracts', (int) $contract->id, [
            '[ด่วน] สัญญาจ้างรอผู้บริหารลงนาม',
            'เลขที่: ' . $contract->contract_no,
            'ลูกค้า: ' . ($contract->employer_company_name ?: '-'),
            'ยอดรวม: ' . $this->baht((float) $contract->total_amount),
        ], route('marketing.v24.contract.show', $contract->id));
    }

    public function notifyPurchaseOrder(PurchaseOrder $po): void
    {
        $this->notify((int) $po->parent_id, self::PROCUREMENT, 'purchase_order', (int) $po->id, [
            $po->is_emergency ? '[ด่วน] ใบสั่งซื้อฉุกเฉินรออนุมัติย้อนหลัง' : '[ด่วน] ใบสั่งซื้อรอผู้บริหารอนุมัติ',
            'เลขที่: ' . ($po->reference_no ?: $po->document_no),
            'ยอดรวม: ' . $this->baht((float) $po->net_amount),
        ], route('purchase-order.show', encrypt($po->id)));
    }

    public function notifyRequisition(StockRequisition $requisition, float $amount, float $threshold): void
    {
        $this->notify((int) $requisition->parent_id, self::PROCUREMENT, 'stock_requisition', (int) $requisition->id, [
            '[ด่วน] ใบเบิกรอผู้บริหารอนุมัติ',
            'เลขที่: ' . $requisition->requisition_no,
            'ยอดรวม: ' . $this->baht($amount) . ($threshold > 0 && $amount > $threshold ? ' (วงเงิน ' . $this->baht($threshold) . ')' : ''),
            $requisition->is_out_of_contract ? 'เบิกเกินสัญญา: ' . $requisition->over_contract_reason : null,
        ], route('stock-requisition.show', encrypt($requisition->id)));
    }

    /** สรุปเอกสารที่ค้างอยู่ที่ผู้บริหาร คืนจำนวนเอกสารที่ค้าง */
    public function sendDigest(int $parentId): int
    {
        if (! $this->config($parentId)['events'][self::DIGEST]) {
            return 0;
        }
        $counts = array_filter([
            'ใบเสนอราคา' => Quotation::query()->where('parent_id', $parentId)->where('approval_status', 'pending_executive')->count(),
            'สัญญาจ้าง' => SecurityEmploymentContract::query()->where('parent_id', $parentId)->where('executive_approval_status', 'pending_executive')->count(),
            'ใบสั่งซื้อ' => PurchaseOrder::query()->where('parent_id', $parentId)->whereIn('status', ['pending_executive_approval', 'emergency_pending_approval'])->count(),
            'ใบเบิก' => StockRequisition::query()->where('parent_id', $parentId)->where('status', 'pending_executive_approval')->count(),
        ]);
        if ($counts !== []) {
            $this->notify($parentId, self::DIGEST, 'digest', $parentId, array_merge(
                ['สรุปเอกสารรอผู้บริหารอนุมัติ ' . btDate(now())],
                array_map(fn ($label, $count) => $label . ': ' . $count . ' รายการ', array_keys($counts), $counts)
            ), route('approval-inbox.index'));
        }

        return array_sum($counts);
    }

    public function lineReady(): bool
    {
        return $this->line->mainOaReady();
    }

    /** @return bool ส่งออกไปจริงหรือไม่ */
    public function sendTest(User $user, int $parentId): bool
    {
        return $this->line->multicast(
            [$user->line_user_id],
            "ข้อความทดสอบจาก Anupol Security\nบัญชีนี้รับแจ้งเตือนผู้บริหารทาง LINE ได้แล้ว",
            'executive_test',
            null,
            $parentId
        );
    }

    /**
     * ผู้บริหารในบริษัทที่เลือกเป็นผู้รับได้ รวมคนที่ยังไม่ผูก LINE เพื่อแสดงสถานะในหน้าตั้งค่า
     *
     * @return Collection<int, User>
     */
    public function executives(int $parentId): Collection
    {
        return User::query()->where('is_active', 1)
            ->where(fn ($q) => $q->where('id', $parentId)->orWhere('parent_id', $parentId)->orWhere('tenant_root_user_id', $parentId))
            ->where(fn ($q) => $q->whereIn('type', ['owner', 'CEO'])->orWhereHas('roles', fn ($r) => $r->whereIn('name', ['owner', 'CEO'])))
            ->orderBy('name')
            ->get()
            // เจ้าของบริษัทอื่นมี parent_id ชี้ไปที่ผู้ดูแลแพลตฟอร์ม จึงต้องเทียบบริษัทจริงอีกชั้น
            ->filter(fn (User $user) => $this->notifications->resolveParentId($user) === $parentId)
            ->values();
    }

    /** @return Collection<int, User> */
    public function resolveExecutiveRecipients(int $parentId): Collection
    {
        $chosen = $this->config($parentId)['recipient_user_ids'];

        $executives = $this->executives($parentId)->when($chosen !== null, fn ($users) => $users->whereIn('id', $chosen));
        if ($this->config($parentId)['include_delegates']) {
            // ผู้รับมอบบทบาทผู้บริหารชั่วคราว (#22) ได้รับแทนระหว่างที่ผู้บริหารไม่อยู่
            $executives = $executives->merge(RoleDelegation::query()->currentlyActive()
                ->where('parent_id', $parentId)->whereIn('delegator_id', $executives->modelKeys())
                ->whereHas('role', fn ($q) => $q->whereIn('name', ['owner', 'CEO']))
                ->with('delegatee')->get()->pluck('delegatee')->filter(fn ($user) => $user && (int) $user->is_active === 1));
        }

        return $executives
            ->unique('id')
            ->filter(fn (User $user) => filled($user->line_user_id))
            ->values();
    }

    /** @return array{events: array<string, bool>, include_delegates: bool, recipient_user_ids: ?list<int>} recipient_user_ids เป็น null คือผู้บริหารทุกคน */
    public function config(int $parentId): array
    {
        $raw = Schema::hasColumn('general_settings', 'executive_line_alert_config')
            ? GeneralSetting::query()->where('parent_id', $parentId)->value('executive_line_alert_config')
            : null;
        $stored = json_decode((string) $raw, true);
        $stored = is_array($stored) ? $stored : [];
        $events = [];
        foreach (self::EVENTS as $event => $default) {
            $events[$event] = (bool) ($stored['events'][$event] ?? $default);
        }

        return [
            'events' => $events,
            'include_delegates' => (bool) ($stored['include_delegates'] ?? true),
            'recipient_user_ids' => is_array($stored['recipient_user_ids'] ?? null) ? array_map('intval', $stored['recipient_user_ids']) : null,
        ];
    }

    /**
     * @param list<string> $events เหตุการณ์ที่เปิด
     * @param ?list<int> $recipientIds null คือผู้บริหารทุกคน
     */
    public function saveConfig(int $parentId, array $events, ?array $recipientIds, bool $includeDelegates = true): void
    {
        $row = GeneralSetting::query()->firstOrNew(['parent_id' => $parentId]);
        $row->executive_line_alert_config = json_encode([
            'events' => array_map(fn ($event) => in_array($event, $events, true), array_combine(array_keys(self::EVENTS), array_keys(self::EVENTS))),
            'include_delegates' => $includeDelegates,
            'recipient_user_ids' => $recipientIds,
        ]);
        $row->save();
    }

    /**
     * ส่งหลังบันทึกข้อมูลเสร็จ จึงไม่ถือล็อกฐานข้อมูลระหว่างรอ LINE และไม่แจ้งรายการที่ถูกย้อนกลับ
     *
     * @param array<int, ?string> $lines
     */
    private function notify(int $parentId, string $event, string $relatedType, int $relatedId, array $lines, string $url): void
    {
        $actor = Auth::user();
        DB::afterCommit(function () use ($parentId, $event, $relatedType, $relatedId, $lines, $url, $actor): void {
            try {
                if (! $this->config($parentId)['events'][$event]) {
                    return;
                }
                $dedupeKey = "exec_line:{$parentId}:{$event}:{$relatedType}:{$relatedId}";
                if ($this->alreadySent($parentId, $dedupeKey)) {
                    return;
                }
                $to = $this->resolveExecutiveRecipients($parentId)
                    ->reject(fn (User $user) => $actor && (int) $user->id === (int) $actor->id)
                    ->pluck('line_user_id')->unique()->values()->all();
                if ($event !== self::DIGEST && $actor) {
                    $lines[] = 'ผู้ส่ง: ' . $actor->name;
                }
                $lines[] = 'เปิดดู/อนุมัติ: ' . $url;
                $this->line->multicast($to, implode("\n", array_filter($lines)), 'executive', $event, $parentId, [
                    'related_type' => $relatedType, 'related_id' => $relatedId, 'dedupe_key' => $dedupeKey,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Executive LINE alert failed', ['event' => $event, 'related_id' => $relatedId, 'message' => $e->getMessage()]);
            }
        });
    }

    private function alreadySent(int $parentId, string $dedupeKey): bool
    {
        return LineMessageLog::query()->where('parent_id', $parentId)->where('dedupe_key', $dedupeKey)
            ->where('status', LineMessageLog::STATUS_SENT)
            ->where('created_at', '>=', now()->subMinutes(self::DEDUPE_MINUTES))->exists();
    }

    private function baht(float $amount): string
    {
        return number_format($amount, 2) . ' บาท';
    }
}

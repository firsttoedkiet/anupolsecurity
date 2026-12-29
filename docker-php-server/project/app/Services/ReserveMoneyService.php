<?php

namespace App\Services;

use App\Models\ReserveMoney;
use App\Models\User;
use App\Repositories\ExpenseRepository;
use App\Repositories\ReserveMoneyRepository;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

class ReserveMoneyService
{
    private const UPLOAD_PATH = 'upload/reserve-money';

    public function __construct(
        protected ReserveMoneyRepository $repository,
        protected ExpenseRepository $expenseRepository
    ) {
    }

    public function getPaginatedList(
        int $parentId,
        ?string $type = null,
        int $perPage = 20,
        ?string $status = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?\Illuminate\Http\Request $request = null
    ) {
        return $this->repository->getPaginatedByParent(
            $parentId,
            $type,
            $perPage,
            $status,
            $startDate,
            $endDate,
            $request
        );
    }

    /**
     * ข้อมูลแยกชีตตาม type สำหรับส่งออก Excel หน้ารายการ
     *
     * @return array<string, Collection>
     */
    public function getIndexExportSheetsData(
        int $parentId,
        ?string $type = null,
        ?string $status = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $items = $this->repository->getForExport($parentId, $type, $status, $startDate, $endDate);
        $grouped = $items->groupBy('type');

        return [
            ReserveMoney::TYPE_GENERAL => $this->buildIndexExportRowsWithTotal(
                $grouped->get(ReserveMoney::TYPE_GENERAL, collect())
            ),
            ReserveMoney::TYPE_FUEL => $this->buildIndexExportRowsWithTotal(
                $grouped->get(ReserveMoney::TYPE_FUEL, collect())
            ),
        ];
    }

    /**
     * ข้อมูลสำรองเบิกเงินสำหรับรวมใน Excel หน้ารายการเบิกเงิน (ใช้ช่วงวันที่เดียวกัน แปลงสถานะจาก withdraw)
     *
     * @return array<string, Collection>
     */
    public function getIndexExportSheetsDataForWithdrawExport(
        int $parentId,
        ?string $withdrawStatus = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $reserveStatus = $this->mapWithdrawMoneyExportStatus($withdrawStatus);

        if ($reserveStatus === false) {
            return [
                ReserveMoney::TYPE_GENERAL => collect(),
                ReserveMoney::TYPE_FUEL => collect(),
            ];
        }

        return $this->getIndexExportSheetsData($parentId, null, $reserveStatus, $startDate, $endDate);
    }

    /**
     * @return string|null|false สถานะ reserve, null = ทั้งหมด, false = ไม่มีข้อมูล (เช่น กรอง Rejected ของ withdraw)
     */
    private function mapWithdrawMoneyExportStatus(?string $withdrawStatus): string|null|false
    {
        return match ($withdrawStatus) {
            'Pending' => ReserveMoney::STATUS_PENDING,
            'Approved' => ReserveMoney::STATUS_APPROVED,
            'Rejected' => false,
            default => null,
        };
    }

    /**
     * @return list<string>
     */
    public static function indexExportHeadingsForType(string $type): array
    {
        $common = [
            __('ชื่อผู้ขอเบิก'),
            __('โอนเงินเข้าบัญชี'),
            __('เลขที่บัญชี'),
            __('สถานะ'),
            __('วันที่สำรองจ่าย'),
            __('รายการ'),
            __('จำนวนเงิน'),
        ];

        if ($type === ReserveMoney::TYPE_FUEL) {
            return array_merge($common, [
                __('รายการปฏิบัติงาน'),
                __('ตำบลต้นทาง'),
                __('ตำบลปลายทาง'),
                __('กม.'),
            ]);
        }

        return array_merge($common, [__('หมายเหตุ')]);
    }

    private function buildIndexExportRowsWithTotal(Collection $records): Collection
    {
        if ($records->isEmpty()) {
            return collect();
        }

        $type = (string) $records->first()->type;

        return $type === ReserveMoney::TYPE_FUEL
            ? $this->buildFuelItemExportRowsWithTotal($records)
            : $this->buildGeneralItemExportRowsWithTotal($records);
    }

    private function buildGeneralItemExportRowsWithTotal(Collection $records): Collection
    {
        $rows = collect();
        $total = 0.0;

        foreach ($records as $record) {
            $context = $this->reserveExportContextFields($record);
            foreach ($record->items as $item) {
                $amount = (float) ($item->amount ?? 0);
                $total += $amount;
                $rows->push(array_merge($context, [
                    $item->item_date ? dateFormatThaiBuddhist($item->item_date) : '-',
                    trim((string) ($item->item_name ?? '')) !== '' ? $item->item_name : '-',
                    $amount,
                    trim((string) ($item->notes ?? '')) !== '' ? $item->notes : '-',
                ]));
            }
        }

        $rows->push(['', '', '', '', '', __('ยอดรวม'), $total, '']);

        return $rows;
    }

    private function buildFuelItemExportRowsWithTotal(Collection $records): Collection
    {
        $rows = collect();
        $total = 0.0;

        foreach ($records as $record) {
            $context = $this->reserveExportContextFields($record);
            foreach ($record->items as $item) {
                $amount = (float) ($item->amount ?? 0);
                $total += $amount;
                $rows->push(array_merge($context, [
                    $item->item_date ? dateFormatThaiBuddhist($item->item_date) : '-',
                    trim((string) ($item->item_name ?? '')) !== '' ? $item->item_name : '-',
                    $amount,
                    trim((string) ($item->work_task ?? '')) !== '' ? $item->work_task : '-',
                    trim((string) ($item->origin_district ?? '')) !== '' ? $item->origin_district : '-',
                    trim((string) ($item->destination_district ?? '')) !== '' ? $item->destination_district : '-',
                    $item->distance_km !== null && $item->distance_km !== '' ? (float) $item->distance_km : '-',
                ]));
            }
        }

        $rows->push(['', '', '', '', '', __('ยอดรวม'), $total, '', '', '', '']);

        return $rows;
    }

    /**
     * @return list<string|int|float>
     */
    private function reserveExportContextFields(ReserveMoney $record): array
    {
        $account = trim((string) ($record->account_number ?? ''));
        $formattedAccount = $account !== '' ? formatBankAccountNumber($account) : '-';

        return [
            $record->requesterDisplayName(),
            $record->transfer_account ?? '-',
            $formattedAccount,
            $record->isApproved() ? __('อนุมัติแล้ว') : __('รออนุมัติ'),
        ];
    }

    public function findByIdAndParent(int $id, int $parentId): ?ReserveMoney
    {
        return $this->repository->findByIdAndParent($id, $parentId);
    }

    /**
     * รายชื่อพนักงานใน tenant สำหรับเลือกผู้ขอเบิกสำรอง
     */
    public function getRequesterUsersForSelect(int $parentId): \Illuminate\Support\Collection
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', ['client'])
            ->orderBy('name')
            ->pluck('name', 'id')
            ->prepend(__('เลือกพนักงาน'), '');
    }

    /**
     * @return array{requester_user_id: int, requester_name: string}
     *
     * @throws InvalidArgumentException
     */
    public function resolveRequesterFromUserId(int $parentId, int $requesterUserId): array
    {
        $user = User::query()
            ->where('id', $requesterUserId)
            ->where('parent_id', $parentId)
            ->whereNotIn('type', ['client'])
            ->first(['id', 'name']);

        if (! $user) {
            throw new InvalidArgumentException(__('ไม่พบพนักงานในระบบ'));
        }

        return [
            'requester_user_id' => (int) $user->id,
            'requester_name' => (string) $user->name,
        ];
    }

    public function create(array $data, array $items = []): ReserveMoney
    {
        $record = ReserveMoney::create($data);
        $this->saveItems($record, $items);

        return $record;
    }

    /**
     * สร้างรายการสำรองจาก HTTP request (ใช้ทั้ง reserve-money และ withdraw-money)
     *
     * @throws InvalidArgumentException
     */
    public function createFromRequest(Request $request, int $parentId, string $type, ?int $createdBy = null): ReserveMoney
    {
        $rules = [
            'requester_user_id' => 'required|integer|min:1',
            'reserve_date' => 'required|date',
            'transfer_account' => 'nullable|string|max:255',
            'account_number' => 'nullable|string|max:50',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload'),
        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $attachments = [];
        foreach ($request->file('attachments', []) ?? [] as $file) {
            if ($file && $file->isValid()) {
                $attachments[] = $this->storeEvidenceFile($file);
            }
        }

        $requester = $this->resolveRequesterFromUserId($parentId, (int) $request->requester_user_id);

        $data = [
            'parent_id' => $parentId,
            'created_by' => $createdBy,
            'requester_user_id' => $requester['requester_user_id'],
            'type' => $type,
            'requester_name' => $requester['requester_name'],
            'reserve_date' => $request->reserve_date,
            'transfer_account' => $request->transfer_account,
            'account_number' => normalizeBankAccountNumber($request->account_number),
            'attachments' => $attachments,
        ];

        $items = $this->parseItemsFromRequest($request, $type);

        return $this->create($data, $items);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function parseItemsFromRequest(Request $request, string $type, ?ReserveMoney $record = null): array
    {
        $items = [];
        $itemNames = $request->input('item_name', []);
        $itemDates = $request->input('item_date', []);
        $amounts = $request->input('item_amount', []);
        $notes = $request->input('item_notes', []);
        $workTasks = $request->input('item_work_task', []);
        $originDistricts = $request->input('item_origin_district', []);
        $destinationDistricts = $request->input('item_destination_district', []);
        $distanceKms = $request->input('item_distance_km', []);

        $existingItems = $record?->items ?? collect();

        foreach ($itemNames as $i => $itemName) {
            $amount = (float) ($amounts[$i] ?? 0);
            if (empty(trim((string) $itemName)) && $amount <= 0 && empty($itemDates[$i] ?? null)) {
                continue;
            }

            $row = [
                'item_date' => $itemDates[$i] ?? null,
                'item_name' => $itemName,
                'amount' => $amount,
                'notes' => $notes[$i] ?? null,
            ];

            if ($type === ReserveMoney::TYPE_FUEL) {
                $row['work_task'] = $workTasks[$i] ?? null;
                $row['origin_district'] = $originDistricts[$i] ?? null;
                $row['destination_district'] = $destinationDistricts[$i] ?? null;
                $row['distance_km'] = isset($distanceKms[$i]) && $distanceKms[$i] !== '' ? (float) $distanceKms[$i] : null;
                if ($request->hasFile("item_odometer_photo.{$i}")) {
                    $row['odometer_photo'] = $this->storeOdometerPhoto($request->file("item_odometer_photo.{$i}"));
                } elseif ($existingItems->has($i) && $existingItems->get($i)->odometer_photo) {
                    $row['odometer_photo'] = $existingItems->get($i)->odometer_photo;
                }
            }

            $items[] = $row;
        }

        return $items;
    }

    /**
     * รายการสำรองสำหรับรวมในหน้า index เบิกเงิน
     */
    public function getRecordsForWithdrawMoneyIndex(
        int $parentId,
        ?string $reserveType = null,
        ?string $withdrawStatus = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): Collection {
        $reserveStatus = $this->mapWithdrawMoneyExportStatus($withdrawStatus);
        if ($reserveStatus === false) {
            return collect();
        }

        $type = match ($reserveType) {
            'reserve_general' => ReserveMoney::TYPE_GENERAL,
            'reserve_fuel' => ReserveMoney::TYPE_FUEL,
            default => null,
        };

        return $this->repository->getForExport($parentId, $type, $reserveStatus, $startDate, $endDate);
    }

    /**
     * รายการสำรองที่ผู้ใช้สร้าง (ประวัติมือถือรปภ.)
     */
    public function getRecordsForUserHistory(
        int $parentId,
        int $userId,
        ?string $reserveTypeKey = null,
        ?string $withdrawStatus = null
    ): Collection {
        $reserveStatus = $this->mapWithdrawMoneyExportStatus($withdrawStatus);
        if ($reserveStatus === false) {
            return collect();
        }

        $type = match ($reserveTypeKey) {
            'reserve_general' => ReserveMoney::TYPE_GENERAL,
            'reserve_fuel' => ReserveMoney::TYPE_FUEL,
            default => null,
        };

        return $this->repository->getByRequesterUserId($parentId, $userId, $type, $reserveStatus);
    }

    /**
     * อัปเดตหัวเอกสารสำรอง (รวมผู้ขอเบิกจาก user)
     *
     * @throws InvalidArgumentException
     */
    public function updateHeaderFromRequest(\Illuminate\Http\Request $request, ReserveMoney $record, int $parentId): array
    {
        $requester = $this->resolveRequesterFromUserId($parentId, (int) $request->requester_user_id);

        return [
            'requester_user_id' => $requester['requester_user_id'],
            'requester_name' => $requester['requester_name'],
            'reserve_date' => $request->reserve_date,
            'transfer_account' => $request->transfer_account,
            'account_number' => normalizeBankAccountNumber($request->account_number),
        ];
    }

    public function sumAmountForWithdrawMoneyIndex(
        int $parentId,
        ?string $reserveType = null,
        ?string $withdrawStatus = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): float {
        return (float) $this->getRecordsForWithdrawMoneyIndex(
            $parentId,
            $reserveType,
            $withdrawStatus,
            $startDate,
            $endDate
        )->sum(fn (ReserveMoney $record) => (float) $record->total_amount);
    }

    public function update(ReserveMoney $record, array $data, array $items = []): ReserveMoney
    {
        $record->update($data);
        $this->saveItems($record, $items);

        return $record;
    }

    public function approve(ReserveMoney $record, int $userId): ReserveMoney
    {
        // TOR SYS-02: ห้ามผู้จัดทำอนุมัติเอง
        if ((int) $record->created_by === $userId
            || ($record->requester_user_id !== null && (int) $record->requester_user_id === $userId)) {
            throw new InvalidArgumentException('ไม่สามารถอนุมัติรายการที่ตนเองจัดทำหรือเป็นผู้ขอได้');
        }

        $record->update([
            'status' => ReserveMoney::STATUS_APPROVED,
            'approved_by' => $userId,
            'approved_at' => now(),
        ]);

        $this->recordExpenseOnApproval($record);

        return $record;
    }

    /**
     * ปฏิเสธใบเงินสำรอง (SYS-04: ต้องมีเหตุผล และห้ามผู้จัดทำ/ผู้ขอปฏิเสธเอง)
     */
    public function reject(ReserveMoney $record, int $userId, string $reason): ReserveMoney
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('กรุณาระบุเหตุผลการปฏิเสธ');
        }

        if ((int) $record->created_by === $userId
            || ($record->requester_user_id !== null && (int) $record->requester_user_id === $userId)) {
            throw new InvalidArgumentException('ไม่สามารถปฏิเสธรายการที่ตนเองจัดทำหรือเป็นผู้ขอได้');
        }

        if ($record->status !== ReserveMoney::STATUS_PENDING) {
            throw new InvalidArgumentException('รายการไม่อยู่ในสถานะรออนุมัติ');
        }

        $record->update([
            'status' => ReserveMoney::STATUS_REJECTED,
            'rejected_by' => $userId,
            'rejected_at' => now(),
            'reject_reason' => trim($reason),
        ]);

        return $record;
    }

    /**
     * @return array{approved: int, skipped: int, self_skipped: int, errors: list<string>}
     */
    public function bulkApproveRecords(array $encryptedIds, int $parentId, int $userId): array
    {
        $approved = 0;
        $skipped = 0;
        $selfSkipped = 0;
        $errors = [];

        foreach ($encryptedIds as $encId) {
            $encId = trim((string) $encId);
            if ($encId === '') {
                continue;
            }

            try {
                $recordId = (int) Crypt::decrypt($encId);
            } catch (\Throwable $e) {
                $errors[] = __('Invalid reserve money selection.');
                continue;
            }

            $record = $this->findByIdAndParent($recordId, $parentId);
            if (! $record) {
                $errors[] = __('ไม่พบข้อมูล') . ' #' . $recordId;
                continue;
            }

            if ($record->isApproved()) {
                $skipped++;
                continue;
            }

            try {
                $this->approve($record, $userId);
                $approved++;
            } catch (InvalidArgumentException $e) {
                // TOR SYS-02: ข้ามรายการที่ผู้จัดทำอนุมัติเอง
                $selfSkipped++;
            }
        }

        return [
            'approved' => $approved,
            'skipped' => $skipped,
            'self_skipped' => $selfSkipped,
            'errors' => array_values(array_unique($errors)),
        ];
    }

    /**
     * บันทึกรายการ expense เมื่อสำรองเบิกเงินได้รับการอนุมัติ
     * - รวมเป็นรายวันตาม item_date หรือ reserve_date
     * - วันเดียวกัน: อัปเดตยอดเดิม (บวกเพิ่ม) เหมือนเบิกเงิน/สั่งซื้อ
     */
    public function recordExpenseOnApproval(ReserveMoney $record): void
    {
        if (!$record->parent_id || !$record->isApproved()) {
            return;
        }

        $parentId = (int) $record->parent_id;
        $amountByDate = $this->amountByDateForExpense($record);
        if ($amountByDate === []) {
            return;
        }

        if ($record->isGeneral()) {
            foreach ($amountByDate as $date => $amount) {
                $this->expenseRepository->updateOrCreateReserveGeneralExpense($parentId, $date, $amount);
            }
        } elseif ($record->isFuel()) {
            foreach ($amountByDate as $date => $amount) {
                $this->expenseRepository->updateOrCreateReserveFuelExpense($parentId, $date, $amount);
            }
        }
    }

    /**
     * หักยอด expense ตามที่เคยบวกตอนอนุมัติ (ใช้ก่อนลบรายการที่อนุมัติแล้ว)
     */
    public function subtractExpenseOnDelete(ReserveMoney $record): void
    {
        if (!$record->parent_id || !$record->isApproved()) {
            return;
        }

        $parentId = (int) $record->parent_id;
        $amountByDate = $this->amountByDateForExpense($record);
        if ($amountByDate === []) {
            return;
        }

        if ($record->isGeneral()) {
            foreach ($amountByDate as $date => $amount) {
                $this->expenseRepository->subtractReserveGeneralExpense($parentId, $date, $amount);
            }
        } elseif ($record->isFuel()) {
            foreach ($amountByDate as $date => $amount) {
                $this->expenseRepository->subtractReserveFuelExpense($parentId, $date, $amount);
            }
        }
    }

    /**
     * @return array<string, float> วันที่ (Y-m-d) => ยอดรวม — สอดคล้องกับ recordExpenseOnApproval
     */
    private function amountByDateForExpense(ReserveMoney $record): array
    {
        $reserveDate = $record->reserve_date ? Carbon::parse($record->reserve_date)->format('Y-m-d') : null;
        if (!$reserveDate) {
            return [];
        }

        $amountByDate = [];
        foreach ($record->items as $item) {
            $date = $item->item_date
                ? Carbon::parse($item->item_date)->format('Y-m-d')
                : $reserveDate;
            $amount = (float) $item->amount;
            if ($amount > 0) {
                $amountByDate[$date] = ($amountByDate[$date] ?? 0) + $amount;
            }
        }

        if ($amountByDate === []) {
            $amountByDate[$reserveDate] = (float) $record->total_amount;
        }

        return $amountByDate;
    }

    /**
     * ยกเลิกเอกสารเงินสำรอง (soft delete พร้อมบันทึกเหตุผล) —
     * หักยอด expense ที่เกิดขึ้นแล้วตามวันเดิม แต่คงไฟล์ภาพ/เอกสารแนบไว้เพื่อให้กู้คืนได้
     */
    public function delete(ReserveMoney $record, string $reason, int $userId): void
    {
        $record->loadMissing('items');
        $this->subtractExpenseOnDelete($record);

        $record->void($reason, $userId);
    }

    public function storeEvidenceFile(UploadedFile $file): string
    {
        $ext = $file->getClientOriginalExtension();
        $name = 'evidence-' . \Str::uuid() . '.' . $ext;

        $file->storeAs(self::UPLOAD_PATH, $name, 'public');

        return $name;
    }

    public function storeOdometerPhoto(UploadedFile $file, ?int $itemId = null): string
    {
        $ext = $file->getClientOriginalExtension();
        $prefix = $itemId ? "item-{$itemId}-" : 'item-';
        $name = $prefix . \Str::uuid() . '.' . $ext;

        $file->storeAs(self::UPLOAD_PATH, $name, 'public');

        return $name;
    }

    private function saveItems(ReserveMoney $record, array $items): void
    {
        $record->items()->delete();

        foreach ($items as $i => $row) {
            $amount = isset($row['amount']) ? (float) $row['amount'] : 0;
            if (empty($row['item_name']) && $amount <= 0 && empty($row['item_date'] ?? null)) {
                continue;
            }

            $itemData = [
                'sort_order' => $i + 1,
                'item_date' => $row['item_date'] ?? null,
                'item_name' => $row['item_name'] ?? '',
                'amount' => $amount,
                'notes' => $row['notes'] ?? null,
            ];

            if ($record->isFuel()) {
                $itemData['work_task'] = $row['work_task'] ?? null;
                $itemData['origin_district'] = $row['origin_district'] ?? null;
                $itemData['destination_district'] = $row['destination_district'] ?? null;
                $itemData['distance_km'] = isset($row['distance_km']) ? (float) $row['distance_km'] : null;
                $itemData['odometer_photo'] = $row['odometer_photo'] ?? null;
            }

            $record->items()->create($itemData);
        }
    }
}

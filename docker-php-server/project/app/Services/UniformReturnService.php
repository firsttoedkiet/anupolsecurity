<?php

namespace App\Services;

use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\UniformReturn;
use App\Models\UniformReturnPayoutCorrection;
use App\Services\Warehouse\WarehouseNotifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class UniformReturnService
{
    public function __construct(
        protected StockMovementService $stockMovementService
    ) {
    }

    /**
     * Process a uniform return, calculate 50% refund & resale price, create/find
     * separate -2ND stock item, and receive returned qty into second-hand stock.
     *
     * @param array<string, mixed> $data
     * @throws InvalidArgumentException
     */
    public function processReturn(array $data, int $parentId, int $createdBy): UniformReturn
    {
        $minMonths = (int) config('warehouse.uniform_return_min_months', 0);
        $monthsWorked = (int) ($data['months_worked'] ?? 0);
        if ($monthsWorked < $minMonths) {
            throw new InvalidArgumentException(__('อายุงานไม่ถึงเกณฑ์รับคืนชุด (ขั้นต่ำ :months เดือน)', ['months' => $minMonths]));
        }

        $quantity = (int) ($data['quantity'] ?? 0);
        if ($quantity <= 0) {
            throw new InvalidArgumentException(__('จำนวนที่รับคืนต้องมากกว่า 0'));
        }

        $refundRate = (float) config('warehouse.uniform_refund_rate', 0.5);
        $secondHandRate = (float) config('warehouse.second_hand_price_rate', 0.5);

        return DB::transaction(function () use ($data, $parentId, $createdBy, $monthsWorked, $quantity, $refundRate, $secondHandRate) {
            $sourceItem = StockItem::where('parent_id', $parentId)->lockForUpdate()->findOrFail((int) $data['stock_item_id']);
            $originalPrice = isset($data['original_price']) && $data['original_price'] !== '' && $data['original_price'] !== null
                ? (float) $data['original_price']
                : ($sourceItem->effectiveGuardDeductPrice() > 0 ? $sourceItem->effectiveGuardDeductPrice() : (float) $sourceItem->unit_price);

            $refundAmount = round($originalPrice * $quantity * $refundRate, 2);
            $resalePrice = round($originalPrice * $secondHandRate, 2);

            $secondHandItem = $this->findOrCreateSecondHandItem($sourceItem, $resalePrice, $parentId);

            $return = UniformReturn::create([
                'parent_id' => $parentId,
                'return_no' => UniformReturn::generateReturnNo($parentId),
                'guard_user_id' => (int) $data['guard_user_id'],
                'stock_item_id' => $sourceItem->id,
                'second_hand_stock_item_id' => $secondHandItem->id,
                'quantity' => $quantity,
                'months_worked' => $monthsWorked,
                'original_price' => $originalPrice,
                'refund_rate' => $refundRate,
                'refund_amount' => $refundAmount,
                'resale_price' => $resalePrice,
                'accounting_status' => 'pending_accounting',
                'returned_at' => $data['returned_at'] ?? now()->toDateString(),
                'created_by' => $createdBy,
                'notes' => $data['notes'] ?? null,
            ]);

            $movement = $this->stockMovementService->receive(
                $secondHandItem->id,
                $quantity,
                'รับคืนชุดมือสอง ' . $return->return_no,
                $parentId,
                $createdBy,
                null,
                'URN ' . $return->return_no
            );

            $dirty = false;
            if (Schema::hasColumn('stock_movements', 'reference_type')) {
                $movement->setAttribute('reference_type', 'uniform_return');
                $dirty = true;
            }
            if (Schema::hasColumn('stock_movements', 'reference_id')) {
                $movement->setAttribute('reference_id', $return->id);
                $dirty = true;
            }
            if ($dirty) {
                $movement->save();
            }

            return $return->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
        }, 3);
    }

    protected function findOrCreateSecondHandItem(StockItem $source, float $resalePrice, int $parentId): StockItem
    {
        $baseCode = trim((string) $source->equipment_code);
        $secondHandCode = str_ends_with(strtoupper($baseCode), '-2ND')
            ? $baseCode
            : ($baseCode !== '' ? $baseCode . '-2ND' : 'EQ-' . $source->id . '-2ND');

        $existing = StockItem::where('parent_id', $parentId)
            ->where('equipment_code', $secondHandCode)
            ->when($source->warehouse_id, fn ($q) => $q->where('warehouse_id', $source->warehouse_id))
            ->lockForUpdate()
            ->first();

        if ($existing) {
            return $existing;
        }

        $attributes = [
            'equipment_code' => $secondHandCode,
            'category_id' => $source->category_id,
            'name' => $source->name . ' (มือสอง)',
            'type' => $source->type,
            'size' => $source->size,
            'quantity' => 0,
            'unit_price' => $resalePrice,
            'selling_price' => $resalePrice,
            'description' => $source->description,
            'brand_model' => $source->brand_model,
            'parent_id' => $parentId,
            'warehouse_id' => $source->warehouse_id,
        ];

        if (Schema::hasColumn('stock_items', 'guard_deduct_price')) {
            $attributes['guard_deduct_price'] = $resalePrice;
        }
        if (Schema::hasColumn('stock_items', 'item_condition')) {
            $attributes['item_condition'] = 'second_hand';
        }
        if (Schema::hasColumn('stock_items', 'min_stock')) {
            $attributes['min_stock'] = 0;
        }

        return StockItem::create($attributes);
    }

    public function settle(UniformReturn $return): UniformReturn
    {
        $return->accounting_status = 'settled';
        $return->save();

        return $return;
    }

    /**
     * Flow 03: Fetch employee's past uniform requisitions & original selling prices.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    public function getEmployeeRequisitionHistory(int $guardUserId, int $parentId)
    {
        return \App\Models\StockRequisitionItem::query()
            ->with(['stockRequisition', 'stockItem'])
            ->whereHas('stockRequisition', function ($q) use ($guardUserId, $parentId) {
                $q->where('parent_id', $parentId)
                    ->where('requester_id', $guardUserId)
                    ->whereIn('status', ['disbursed', 'partially_disbursed', 'completed']);
            })
            ->orderByDesc('id')
            ->get()
            ->map(function ($item) {
                return [
                    'requisition_id' => $item->stock_requisition_id,
                    'requisition_no' => $item->stockRequisition?->requisition_no,
                    'requisition_date' => $item->stockRequisition?->requisition_date?->format('Y-m-d'),
                    'stock_item_id' => $item->stock_item_id,
                    'item_name' => $item->stockItem?->name,
                    'quantity' => (int) ($item->disbursed_qty ?: $item->quantity),
                    'original_price' => (float) $item->unit_price,
                ];
            });
    }

    /**
     * รายการที่พนักงานยังขอขายคืนได้ รวมสินค้าเดียวกันในใบเบิกเดียวกันเป็นบรรทัดเดียว ตัดรายการที่คืนครบแล้วออก
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    public function getReturnableLines(int $employeeId, int $parentId): \Illuminate\Support\Collection
    {
        $key = fn ($requisitionId, $itemId) => $requisitionId . ':' . $itemId;
        $returned = $this->countedReturns($employeeId, $parentId)
            ->get(['source_requisition_id', 'stock_item_id', 'quantity'])
            ->groupBy(fn ($row) => $key($row->source_requisition_id, $row->stock_item_id))
            ->map(fn ($rows) => (int) $rows->sum('quantity'));

        return collect($this->getEmployeeRequisitionHistory($employeeId, $parentId)->all())
            ->groupBy(fn ($row) => $key($row['requisition_id'], $row['stock_item_id']))
            ->map(function ($rows, $lineKey) use ($returned) {
                $issued = (int) $rows->sum('quantity');

                return ['quantity' => $issued, 'returnable_qty' => $issued - (int) $returned->get($lineKey, 0)] + $rows->first();
            })
            ->filter(fn ($row) => $row['returnable_qty'] > 0)
            ->values();
    }

    /** ใบรับคืนที่นับเป็นจำนวนที่คืนแล้ว ไม่รวมใบที่ไม่อนุมัติหรือพนักงานไม่ตกลงขาย */
    private function countedReturns(int $employeeId, int $parentId)
    {
        return UniformReturn::where('parent_id', $parentId)
            ->where('guard_user_id', $employeeId)
            ->where(fn ($q) => $q->whereNull('approval_status')->orWhere('approval_status', '!=', 'rejected'))
            ->where(fn ($q) => $q->whereNull('employee_agreed')->orWhere('employee_agreed', true));
    }

    /**
     * Flow 03: Submit buyback inspection (usable -> pending approval, or rejected -> closed with no credit).
     *
     * @param array<string, mixed> $data
     * @param array<int, UploadedFile> $photos
     */
    public function submitBuybackRequest(array $data, int $parentId, int $proposedBy, ?UniformReturn $request = null, array $photos = []): UniformReturn
    {
        // ข้อ 15: พนักงานต้องส่งคำขอขายคืนเองเท่านั้น คลังตรวจสภาพและตีราคาจากคำขอของพนักงานเท่านั้น
        if (!$request) {
            throw new InvalidArgumentException(__('พนักงานต้องส่งคำขอขายคืนด้วยตนเองก่อน คลังไม่สามารถสร้างคำขอแทนได้'));
        }
        // ผู้ขายคืนและใบเบิกอ้างอิงมาจากคำขอของพนักงาน แก้ไม่ได้
        $data['guard_user_id'] = $request->guard_user_id;
        $data['source_requisition_id'] = $request->source_requisition_id;
        $quantity = (int) ($data['quantity'] ?? 0);
        if ($quantity <= 0) {
            throw new InvalidArgumentException(__('จำนวนที่รับคืนต้องมากกว่า 0'));
        }

        $conditionStatus = (string) ($data['condition_status'] ?? 'usable');
        if (!in_array($conditionStatus, ['usable', 'rejected'], true)) {
            throw new InvalidArgumentException(__('สถานะสภาพชุดไม่ถูกต้อง'));
        }

        $minMonths = (int) config('warehouse.uniform_return_min_months', 0);
        $monthsWorked = (int) ($data['months_worked'] ?? 0);
        if ($conditionStatus === 'usable' && $monthsWorked < $minMonths) {
            throw new InvalidArgumentException(__('อายุงานไม่ถึงเกณฑ์รับคืนชุด (ขั้นต่ำ :months เดือน)', ['months' => $minMonths]));
        }

        $newPhotoPaths = [];
        try {
            return DB::transaction(function () use ($data, $parentId, $proposedBy, $quantity, $conditionStatus, $monthsWorked, $request, $photos, &$newPhotoPaths) {
                $lockedRequest = $request ? UniformReturn::lockForUpdate()->findOrFail($request->id) : null;
                if ($lockedRequest && $lockedRequest->approval_status !== 'requested') {
                    throw new InvalidArgumentException(__('คำขอนี้ตรวจสภาพไปแล้ว'));
                }
                if ($lockedRequest && (int) $lockedRequest->guard_user_id === $proposedBy) {
                    throw new InvalidArgumentException(__('ผู้ขอขายคืนตรวจสภาพชุดของตนเองไม่ได้'));
                }
                $sourceItem = StockItem::where('parent_id', $parentId)->findOrFail((int) $data['stock_item_id']);
                $originalPrice = isset($data['original_price']) && $data['original_price'] !== '' && $data['original_price'] !== null
                    ? (float) $data['original_price']
                    : ($sourceItem->effectiveGuardDeductPrice() > 0 ? $sourceItem->effectiveGuardDeductPrice() : (float) $sourceItem->unit_price);

                // WPF-04: คลังกรอกราคารับซื้อรวมเป็นบาทตามสภาพจริง ระบบไม่คูณอัตราให้
                if ($conditionStatus === 'usable' && !is_numeric($data['refund_amount'] ?? null)) {
                    throw new InvalidArgumentException(__('กรุณาระบุราคาที่เสนอรับซื้อคืน (บาท)'));
                }
                $refundAmount = $conditionStatus === 'usable' ? round((float) $data['refund_amount'], 2) : 0.0;
                $resalePrice = isset($data['resale_price']) && $data['resale_price'] !== ''
                    ? (float) $data['resale_price']
                    : round($originalPrice * (float) config('warehouse.second_hand_price_rate', 0.5), 2);

                $this->assertWithinIssuedQuantity($data, $sourceItem, $quantity, $parentId, $lockedRequest?->id);

                $existingPhotos = is_array($lockedRequest?->photo_paths) ? $lockedRequest->photo_paths : [];
                $mergedPhotos = $this->storeUploadedPhotos($photos, $existingPhotos, $newPhotoPaths);

                $attributes = [
                    'guard_user_id' => (int) $data['guard_user_id'],
                    'source_requisition_id' => !empty($data['source_requisition_id']) ? (int) $data['source_requisition_id'] : null,
                    'stock_item_id' => $sourceItem->id,
                    'second_hand_stock_item_id' => null,
                    'quantity' => $quantity,
                    'condition_status' => $conditionStatus,
                    'rejection_reason' => $conditionStatus === 'rejected' ? ($data['rejection_reason'] ?? null) : null,
                    'disposition_notes' => $data['disposition_notes'] ?? null,
                    'months_worked' => $monthsWorked,
                    'original_price' => $originalPrice,
                    'refund_rate' => null,
                    'refund_amount' => $refundAmount,
                    'credit_amount' => 0,
                    'resale_price' => $resalePrice,
                    'repair_cost' => (float) ($data['repair_cost'] ?? 0),
                    'accounting_status' => 'pending_accounting',
                    'approval_status' => $conditionStatus === 'usable' ? 'pending' : 'rejected',
                    'item_return_status' => $conditionStatus === 'usable' ? null : 'pending',
                    'proposed_by' => $proposedBy,
                    'revised_by' => null,
                    'sendback_reason' => null,
                    'returned_at' => $data['returned_at'] ?? now()->toDateString(),
                    'notes' => $data['notes'] ?? ($lockedRequest?->notes),
                ];
                if (Schema::hasColumn('uniform_returns', 'photo_paths')) {
                    $attributes['photo_paths'] = $mergedPhotos !== [] ? $mergedPhotos : null;
                }
                if ($lockedRequest) {
                    $this->resetEmployeeAgreement($lockedRequest);
                    $lockedRequest->update($attributes);
                    $return = $lockedRequest;
                } else {
                    $return = UniformReturn::create($attributes + [
                        'parent_id' => $parentId,
                        'return_no' => UniformReturn::generateReturnNo($parentId),
                        'created_by' => $proposedBy,
                    ]);
                }

                if ($conditionStatus === 'usable') {
                    $this->notifyOffer($return);
                } else {
                    $this->notifyEmployee($return, 'ชุดที่ขอขายคืนไม่ผ่านการตรวจ', 'ไม่ผ่านการตรวจ เหตุผล: ' . $return->rejection_reason . ' กรุณารับชุดคืนจากคลัง');
                }

                return $return;
            }, 3);
        } catch (\Throwable $e) {
            $this->cleanupUploadedPhotos($newPhotoPaths);
            throw $e;
        }
    }

    /**
     * Flow 03.2: พนักงานส่งคำขอขายคืนเอง คลังตรวจสภาพและตีราคาในขั้นถัดไป
     *
     * @param array<string, mixed> $data
     * @param array<int, UploadedFile> $photos
     */
    public function requestBuyback(array $data, int $parentId, int $employeeId, array $photos = []): UniformReturn
    {
        $line = $this->getEmployeeRequisitionHistory($employeeId, $parentId)
            ->first(fn ($row) => $row['requisition_id'] === (int) $data['source_requisition_id'] && $row['stock_item_id'] === (int) $data['stock_item_id']);
        if (!$line) {
            throw new InvalidArgumentException(__('ไม่พบชุดนี้ในประวัติการเบิกของคุณ กรุณาติดต่อคลัง'));
        }
        $quantity = (int) $data['quantity'];
        if ($quantity <= 0) {
            throw new InvalidArgumentException(__('จำนวนที่รับคืนต้องมากกว่า 0'));
        }

        $newPhotoPaths = [];
        try {
            return DB::transaction(function () use ($data, $parentId, $employeeId, $line, $quantity, $photos, &$newPhotoPaths) {
                $item = StockItem::where('parent_id', $parentId)->lockForUpdate()->findOrFail((int) $line['stock_item_id']);
                $this->assertWithinIssuedQuantity(['guard_user_id' => $employeeId, 'source_requisition_id' => $line['requisition_id']], $item, $quantity, $parentId);

                $storedPhotos = $this->storeUploadedPhotos($photos, [], $newPhotoPaths);

                $attrs = [
                    'parent_id' => $parentId,
                    'return_no' => UniformReturn::generateReturnNo($parentId),
                    'guard_user_id' => $employeeId,
                    'source_requisition_id' => $line['requisition_id'],
                    'stock_item_id' => $item->id,
                    'quantity' => $quantity,
                    'condition_status' => 'usable',
                    'months_worked' => 0,
                    'original_price' => $line['original_price'],
                    'refund_rate' => null,
                    'refund_amount' => 0,
                    'credit_amount' => 0,
                    'resale_price' => 0,
                    'accounting_status' => 'pending_accounting',
                    'approval_status' => 'requested',
                    'returned_at' => now()->toDateString(),
                    'created_by' => $employeeId,
                    'notes' => $data['notes'] ?? null,
                ];
                if (Schema::hasColumn('uniform_returns', 'photo_paths')) {
                    $attrs['photo_paths'] = $storedPhotos !== [] ? $storedPhotos : null;
                }

                $return = UniformReturn::create($attrs);
                $this->notifyPermission($return, 'manage stock', 'คำขอขายคืนชุดรอตรวจสภาพ', 'พนักงานขอขายคืน ' . $item->name . ' ' . $quantity . ' ชิ้น กรุณารับของและตรวจสภาพ');

                return $return;
            }, 3);
        } catch (\Throwable $e) {
            $this->cleanupUploadedPhotos($newPhotoPaths);
            throw $e;
        }
    }

    /**
     * ข้อ 18: บันทึกรูปชุดที่อัปโหลดเพิ่ม (ไม่ทับรูปเดิม, สูงสุด 5 รูป, รูปละไม่เกิน 5 MB)
     *
     * @param  array<int, UploadedFile>  $photos
     * @param  array<int, string>  $existing
     * @param  array<int, string>  $newPathsOut
     * @return array<int, string>
     */
    protected function storeUploadedPhotos(array $photos, array $existing, array &$newPathsOut): array
    {
        $validFiles = array_values(array_filter($photos, fn ($f) => $f instanceof UploadedFile));
        if ($validFiles === []) {
            return array_values($existing);
        }
        if (count($existing) + count($validFiles) > 5) {
            throw new InvalidArgumentException(__('แนบรูปชุดได้ไม่เกิน 5 รูป'));
        }
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $merged = array_values($existing);
        foreach ($validFiles as $file) {
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
            if (!in_array($ext, $allowedExt, true)) {
                throw new InvalidArgumentException(__('รองรับเฉพาะไฟล์รูปภาพ jpg, jpeg, png, webp'));
            }
            if ($file->getSize() !== false && $file->getSize() > 5 * 1024 * 1024) {
                throw new InvalidArgumentException(__('ขนาดรูปภาพต้องไม่เกิน 5 MB ต่อรูป'));
            }
            $path = $file->store('warehouse/uniform_photos', 'public');
            $newPathsOut[] = $path;
            $merged[] = $path;
        }

        return $merged;
    }

    /** @param array<int, string> $paths */
    protected function cleanupUploadedPhotos(array $paths): void
    {
        foreach ($paths as $path) {
            Storage::disk('public')->delete($path);
        }
    }

    protected function notifyOffer(UniformReturn $return): void
    {
        $this->notifyEmployee($return, 'ข้อเสนอรับซื้อคืนชุด', 'คลังเสนอรับซื้อคืน ' . number_format((float) $return->refund_amount, 2) . ' บาท กรุณาตกลงหรือไม่ตกลง');
    }

    protected function notifyEmployee(UniformReturn $return, string $title, string $text): void
    {
        $this->notifyUser((int) $return->guard_user_id, $return, $title, $text);
    }

    protected function notifyUser(?int $userId, UniformReturn $return, string $title, string $text): void
    {
        app(WarehouseNotifier::class)->send($userId, $title . ': ' . $return->return_no, $return->return_no . ' ' . $text, route('uniform-return.show', $return->id), 'uniform_return', (int) $return->id);
    }

    protected function notifyPermission(UniformReturn $return, string $permission, string $title, string $text): void
    {
        app(WarehouseNotifier::class)->sendToPermissions((int) $return->parent_id, [$permission], $title . ': ' . $return->return_no, $return->return_no . ' ' . $text, route('uniform-return.show', $return->id), 'uniform_return', (int) $return->id);
    }

    /**
     * Flow 03 Stage 3: Approve buyback price & credit (Maker != Approver, approval/signing ONLY).
     * Second-hand (-2ND) stock is received exclusively in Stage 4 warehouseIntake().
     */
    public function approveBuyback(
        UniformReturn $return,
        int $approverId,
        ?float $overrideAmount = null,
        ?float $resalePrice = null,
        ?float $repairCost = null,
        ?string $approvalSignature = null
    ): UniformReturn {
        return DB::transaction(function () use ($return, $approverId, $overrideAmount, $resalePrice, $repairCost, $approvalSignature) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);

            if ($locked->approval_status !== 'pending' || $locked->condition_status !== 'usable') {
                throw new InvalidArgumentException(__('รายการคืนชุดนี้ไม่ได้อยู่ในสถานะรออนุมัติรับซื้อคืน'));
            }

            if ($locked->employee_agreed !== true) {
                throw new InvalidArgumentException(__('พนักงานต้องยืนยันตกลงขายคืนในขั้นที่ 2 ก่อนจึงจะพิจารณาอนุมัติได้'));
            }

            $this->assertApproverSeparationOfDuties($locked, $approverId);

            $creditAmount = round($overrideAmount ?? (float) $locked->refund_amount, 2);

            // พนักงานตกลงไว้ที่ราคาเดิม ถ้าผู้อนุมัติเปลี่ยนราคา ต้องให้พนักงานตกลงใหม่ก่อน
            if (abs($creditAmount - (float) $locked->refund_amount) >= 0.005) {
                $locked->refund_amount = $creditAmount;
                $this->resetEmployeeAgreement($locked);
                $locked->save();
                $this->notifyOffer($locked);

                return $locked->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
            }

            $finalResale = $resalePrice !== null ? $resalePrice : (float) $locked->resale_price;
            $finalRepair = $repairCost !== null ? $repairCost : (float) ($locked->repair_cost ?? 0);

            $locked->refund_amount = $creditAmount;
            $locked->credit_amount = $creditAmount;
            $locked->resale_price = $finalResale;
            $locked->repair_cost = $finalRepair;
            $locked->approval_status = 'approved';
            $locked->approved_by = $approverId;
            $locked->approved_at = now();
            if ($approvalSignature !== null && Schema::hasColumn('uniform_returns', 'approval_signature')) {
                $locked->approval_signature = $approvalSignature;
            }
            if (
                Schema::hasColumn('uniform_returns', 'warehouse_intake_status')
                && in_array($locked->warehouse_intake_status, [null, '', 'discrepancy'], true)
            ) {
                $locked->warehouse_intake_status = 'pending_intake';
            }
            $locked->save();
            $this->notifyPermission($locked, 'manage stock', 'รับซื้อคืนอนุมัติแล้ว รอตรวจนับรับเข้า', 'อนุมัติแล้ว กรุณาตรวจนับและรับเข้าคลังมือสอง');

            return $locked->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
        }, 3);
    }

    /**
     * Flow 03 Wave 6 Stage 2: Employee agrees or declines the buyback valuation.
     */
    public function recordEmployeeAgreement(
        UniformReturn $return,
        bool $agreed,
        ?string $notes = null,
        ?int $actorId = null,
        ?UploadedFile $proof = null
    ): UniformReturn {
        return DB::transaction(function () use ($return, $agreed, $notes, $actorId, $proof) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);

            if ($locked->condition_status !== 'usable') {
                throw new InvalidArgumentException(__('รายการที่ไม่ผ่านเกณฑ์สภาพชุดไม่สามารถบันทึกการตกลงได้'));
            }

            if ($locked->employee_agreed !== null || $locked->approval_status !== 'pending') {
                throw new InvalidArgumentException(__('ไม่สามารถเปลี่ยนแปลงผลตกลงของพนักงานได้ เนื่องจากได้บันทึกผลหรือดำเนินการในขั้นถัดไปแล้ว'));
            }

            // ข้อ 15: เฉพาะพนักงานเจ้าของคำขอเท่านั้นที่ตกลง/ไม่ตกลงได้ (ห้ามทำแทนและห้ามส่ง actorId ว่าง)
            if ($actorId === null || $actorId !== (int) $locked->guard_user_id) {
                throw new InvalidArgumentException(__('เฉพาะพนักงานเจ้าของคำขอเท่านั้นที่สามารถยืนยันตกลงหรือไม่ตกลงขายคืนได้'));
            }
            $locked->employee_agreed_by = $actorId;
            $locked->employee_agreed = $agreed;
            $locked->employee_agreed_at = now();
            $missing = $agreed ? $this->missingApprovalData($locked) : [];
            if ($missing !== []) {
                $locked->approval_status = 'sent_back';
                $locked->sendback_reason = __('ข้อมูลยังไม่ครบ: :fields', ['fields' => implode(', ', $missing)]);
                $locked->notes = trim(($locked->notes ? $locked->notes . "\n" : '') . '[ส่งกลับแก้ไข: ' . $locked->sendback_reason . ']');
            } elseif ($agreed) {
                $locked->approval_status = 'pending';
            } else {
                $locked->approval_status = 'cancelled';
                $locked->item_return_status = 'pending';
            }
            if ($notes !== null && trim($notes) !== '') {
                $locked->notes = trim(($locked->notes ? $locked->notes . "\n" : '') . trim($notes));
            }
            $locked->save();
            if ($missing !== []) {
                $this->notifyEmployee($locked, 'คำขอรับซื้อคืนข้อมูลไม่ครบ', 'ยังส่งอนุมัติไม่ได้ ' . $locked->sendback_reason . ' กรุณาแก้ไขแล้วส่งใหม่');
            } elseif ($agreed) {
                $this->notifyPermission($locked, 'approve uniform buyback', 'คำขอรับซื้อคืนรออนุมัติ', 'พนักงานตกลงขายคืนแล้ว กรุณาพิจารณาอนุมัติ');
            } else {
                $this->notifyUser((int) $locked->proposed_by, $locked, 'พนักงานไม่ตกลงขายคืน', 'พนักงานไม่ตกลงขายคืน กรุณาคืนชุดให้พนักงาน');
            }

            return $locked->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
        }, 3);
    }

    /**
     * Flow 03 Wave 6 Stage 3: Approver sends buyback back to Warehouse for revision (SoD).
     */
    public function sendBackBuyback(UniformReturn $return, int $approverId, string $reason): UniformReturn
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException(__('กรุณาระบุเหตุผลการส่งกลับแก้ไข'));
        }

        return DB::transaction(function () use ($return, $approverId, $trimmed) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);

            if ($locked->approval_status !== 'pending') {
                throw new InvalidArgumentException(__('สามารถส่งกลับแก้ไขได้เฉพาะรายการที่รออนุมัติเท่านั้น'));
            }

            if ($locked->employee_agreed !== true) {
                throw new InvalidArgumentException(__('พนักงานต้องยืนยันตกลงขายคืนในขั้นที่ 2 ก่อนจึงจะพิจารณาอนุมัติหรือส่งกลับแก้ไขได้'));
            }

            $this->assertApproverSeparationOfDuties($locked, $approverId);

            $locked->approval_status = 'sent_back';
            $locked->sendback_reason = $trimmed;
            $locked->notes = trim(($locked->notes ? $locked->notes . "\n" : '') . '[หัวหน้าคลังส่งกลับแก้ไข] ' . $trimmed);
            $locked->save();
            $this->notifyEmployee($locked, 'คำขอรับซื้อคืนถูกส่งกลับแก้ไข', 'ถูกส่งกลับแก้ไข เหตุผล: ' . $trimmed . ' กรุณาแก้ไขและส่งคำขอใหม่');

            return $locked->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
        }, 3);
    }

    /**
     * ข้อ 16: คำขอที่ถูกส่งกลับ พนักงานเจ้าของคำขอแก้ไขและส่งใหม่ → กลับไป requested ให้คลังตรวจสภาพและตีราคาใหม่ทุกครั้ง
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $photos
     */
    public function resubmitBuyback(UniformReturn $return, array $data, ?int $editorId = null, array $photos = []): UniformReturn
    {
        $newPhotoPaths = [];
        try {
            return DB::transaction(function () use ($return, $data, $editorId, $photos, &$newPhotoPaths) {
                $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);

                if ($locked->approval_status !== 'sent_back') {
                    throw new InvalidArgumentException(__('สามารถส่งคำขอใหม่ได้เฉพาะรายการที่ถูกส่งกลับแก้ไขเท่านั้น'));
                }

                if ($editorId === null || $editorId !== (int) $locked->guard_user_id) {
                    throw new InvalidArgumentException(__('เฉพาะพนักงานเจ้าของคำขอเท่านั้นที่สามารถแก้ไขและส่งคำขอขายคืนใหม่ได้'));
                }

                $newQty = isset($data['quantity']) && $data['quantity'] !== '' && $data['quantity'] !== null
                    ? (int) $data['quantity']
                    : (int) $locked->quantity;
                if ($newQty < 1) {
                    throw new InvalidArgumentException(__('จำนวนที่รับคืนต้องมากกว่า 0'));
                }

                $sourceItem = $locked->stockItem;
                if ($sourceItem) {
                    $this->assertWithinIssuedQuantity(
                        $locked->only(['guard_user_id', 'source_requisition_id']),
                        $sourceItem,
                        $newQty,
                        (int) $locked->parent_id,
                        (int) $locked->id
                    );
                }

                $locked->quantity = $newQty;
                if (array_key_exists('notes', $data) && $data['notes'] !== null) {
                    $trimmedNotes = trim((string) $data['notes']);
                    if ($trimmedNotes !== '') {
                        $locked->notes = trim(($locked->notes ? $locked->notes . "\n" : '') . '[พนักงานแก้ไขส่งใหม่] ' . $trimmedNotes);
                    }
                }
                if ($locked->sendback_reason && !str_contains((string) $locked->notes, (string) $locked->sendback_reason)) {
                    $locked->notes = trim(($locked->notes ? $locked->notes . "\n" : '') . '[ประวัติส่งกลับ] ' . $locked->sendback_reason);
                }

                if (Schema::hasColumn('uniform_returns', 'photo_paths') && $photos !== []) {
                    $existingPhotos = is_array($locked->photo_paths) ? $locked->photo_paths : [];
                    $locked->photo_paths = $this->storeUploadedPhotos($photos, $existingPhotos, $newPhotoPaths);
                }

                $this->resetEmployeeAgreement($locked);
                $locked->approval_status = 'requested';
                $locked->sendback_reason = null;
                $locked->approved_by = null;
                $locked->approved_at = null;
                $locked->approval_signature = null;
                $locked->credit_amount = 0;
                $locked->intake_counted_qty = null;
                $locked->intake_condition = null;
                $locked->warehouse_verified_by = null;
                $locked->warehouse_verified_at = null;
                $locked->revised_by = null;
                if (Schema::hasColumn('uniform_returns', 'warehouse_intake_status')) {
                    $locked->warehouse_intake_status = 'pending_intake';
                }
                if (Schema::hasColumn('uniform_returns', 'finance_review_status')) {
                    $locked->finance_review_status = 'pending';
                }
                $locked->save();

                $this->notifyPermission($locked, 'manage stock', 'คำขอขายคืนชุดแก้ไขแล้ว รอตรวจสภาพใหม่', 'พนักงานแก้ไขคำขอและส่งใหม่แล้ว กรุณาตรวจสภาพและตีราคาใหม่');

                return $locked->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
            }, 3);
        } catch (\Throwable $e) {
            $this->cleanupUploadedPhotos($newPhotoPaths);
            throw $e;
        }
    }

    /**
     * รับคืนได้ไม่เกินจำนวนที่พนักงานเคยเบิก หักที่เคยคืนแล้ว
     * ชุดที่แจกก่อนใช้ระบบไม่มีประวัติเบิก จึงรับคืนได้โดยให้ผู้อนุมัติพิจารณา
     *
     * @param array<string, mixed> $data
     */
    protected function assertWithinIssuedQuantity(array $data, StockItem $item, int $quantity, int $parentId, ?int $ignoreReturnId = null): void
    {
        $guardId = (int) $data['guard_user_id'];
        $sourceId = !empty($data['source_requisition_id']) ? (int) $data['source_requisition_id'] : null;
        $issued = (int) $this->getEmployeeRequisitionHistory($guardId, $parentId)
            ->where('stock_item_id', $item->id)
            ->when($sourceId, fn ($rows) => $rows->where('requisition_id', $sourceId))
            ->sum('quantity');

        if ($sourceId && $issued === 0) {
            throw new InvalidArgumentException(__('ใบเบิกที่อ้างอิงไม่ใช่ของพนักงานคนนี้ หรือไม่มีสินค้ารายการนี้'));
        }
        if ($issued === 0) {
            return;
        }

        $returned = (int) $this->countedReturns($guardId, $parentId)
            ->where('stock_item_id', $item->id)
            ->when($sourceId, fn ($q) => $q->where('source_requisition_id', $sourceId))
            ->when($ignoreReturnId, fn ($q) => $q->where('id', '!=', $ignoreReturnId))
            ->sum('quantity');
        if ($quantity > $issued - $returned) {
            throw new InvalidArgumentException(__('จำนวนที่คืนเกินจำนวนที่พนักงานเคยเบิก คืนได้อีก :qty', ['qty' => max(0, $issued - $returned)]));
        }
    }

    /**
     * Flow 03.2: ข้อมูลที่ต้องครบก่อนส่งให้หัวหน้าคลังอนุมัติ ได้แก่ ผู้ขอ สินค้า จำนวน และมูลค่า
     *
     * @return list<string>
     */
    protected function missingApprovalData(UniformReturn $return): array
    {
        return array_keys(array_filter([
            __('ผู้ขอ') => !$return->guardUser()->exists(),
            __('สินค้า') => !$return->stockItem()->exists(),
            __('จำนวน') => (int) $return->quantity <= 0,
            __('มูลค่า') => (float) $return->refund_amount <= 0,
        ]));
    }

    protected function resetEmployeeAgreement(UniformReturn $return): void
    {
        $return->employee_agreed = null;
        $return->employee_agreed_at = null;
        $return->employee_agreed_by = null;
        $return->employee_agreement_proof = null;
    }

    protected function getNetReceivedQty(int $uniformReturnId): int
    {
        if (!Schema::hasColumn('stock_movements', 'reference_type') || !Schema::hasColumn('stock_movements', 'reference_id')) {
            return 0;
        }

        $received = (int) StockMovement::where('reference_type', 'uniform_return')
            ->where('reference_id', $uniformReturnId)
            ->where('type', 'receive')
            ->sum('quantity');

        $reversed = (int) StockMovement::where('reference_type', 'uniform_return')
            ->where('reference_id', $uniformReturnId)
            ->where('type', 'issue')
            ->sum('quantity');

        return max(0, $received - $reversed);
    }

    /**
     * Flow 03 Wave 6 Stage 4: Warehouse verifies & receives approved uniform into -2ND stock (sole -2ND intake point, duplicate-guarded).
     */
    public function warehouseIntake(UniformReturn $return, int $userId, int $countedQty, string $condition): UniformReturn
    {
        return DB::transaction(function () use ($return, $userId, $countedQty, $condition) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);

            if ($locked->approval_status !== 'approved') {
                throw new InvalidArgumentException(__('รายการต้องได้รับการอนุมัติเครดิตซื้อคืนก่อนรับเข้าสต็อกมือสอง'));
            }

            if ($locked->warehouse_intake_status === 'received') {
                throw new InvalidArgumentException(__('รายการนี้รับเข้าสต็อกมือสองเรียบร้อยแล้ว (ป้องกันการรับซ้ำ)'));
            }

            if ($countedQty !== (int) $locked->quantity || $condition !== 'usable') {
                throw new InvalidArgumentException(__('ผลตรวจนับไม่ตรงกับที่อนุมัติ (:qty ชิ้น สภาพใช้งานได้) กรุณากด "ตรวจนับไม่ตรง / ส่งกลับแก้ไข"', ['qty' => (int) $locked->quantity]));
            }
            $locked->intake_counted_qty = $countedQty;
            $locked->intake_condition = $condition;

            $netReceivedQty = $this->getNetReceivedQty((int) $locked->id);

            if ($netReceivedQty <= 0) {
                $sourceItem = StockItem::where('parent_id', $locked->parent_id)->lockForUpdate()->findOrFail($locked->stock_item_id);
                $finalResale = (float) $locked->resale_price;
                $secondHandItem = $this->findOrCreateSecondHandItem($sourceItem, $finalResale, (int) $locked->parent_id);

                $creditAmount = (float) $locked->credit_amount;
                $unitCreditCost = (int) $locked->quantity > 0 ? round($creditAmount / (int) $locked->quantity, 2) : 0.0;
                $finalRepair = (float) ($locked->repair_cost ?? 0);
                $secondHandItem->unit_price = round($unitCreditCost + ((int) $locked->quantity > 0 ? $finalRepair / (int) $locked->quantity : 0), 2);
                $secondHandItem->selling_price = $finalResale;
                $secondHandItem->save();

                $locked->second_hand_stock_item_id = $secondHandItem->id;

                $movement = $this->stockMovementService->receive(
                    $secondHandItem->id,
                    (int) $locked->quantity,
                    'คลังรับเข้าชุดมือสอง (ตรวจนับตรงตามอนุมัติ) ' . $locked->return_no,
                    (int) $locked->parent_id,
                    $userId,
                    null,
                    'URN ' . $locked->return_no
                );

                if (Schema::hasColumn('stock_movements', 'reference_type')) {
                    $movement->setAttribute('reference_type', 'uniform_return');
                    $movement->setAttribute('reference_id', $locked->id);
                    $movement->save();
                }
            }

            $locked->warehouse_intake_status = 'received';
            $locked->warehouse_verified_by = $userId;
            $locked->warehouse_verified_at = now();
            if ($locked->finance_review_status === 'fix_required') {
                $locked->finance_review_status = 'pending';
            }
            $locked->save();
            $this->notifyPermission($locked, 'verify 3way match', 'รับซื้อคืนรอจ่ายเงิน', 'รับเข้าคลังแล้ว รอจ่าย ' . number_format((float) $locked->credit_amount, 2) . ' บาท');

            return $locked->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
        }, 3);
    }

    /**
     * Flow 03 Stage 4: Warehouse reports intake discrepancy (qty/condition mismatch).
     * Reverses -2ND stock safely via stockMovementService->issue() if already received,
     * sets warehouse_intake_status = 'discrepancy' and returns approval_status to 'sent_back'.
     */
    public function reportWarehouseIntakeDiscrepancy(
        UniformReturn $return,
        int $userId,
        string $reason,
        bool $returnToSentBack = true,
        ?int $countedQty = null,
        ?string $condition = null
    ): UniformReturn {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException(__('กรุณาระบุเหตุผล/รายละเอียดความไม่ตรงของการตรวจนับ'));
        }

        return DB::transaction(function () use ($return, $userId, $trimmed, $returnToSentBack, $countedQty, $condition) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);

            if ($locked->approval_status !== 'approved') {
                throw new InvalidArgumentException(__('สามารถแจ้งผลตรวจนับไม่ตรงได้เฉพาะรายการที่ผ่านการอนุมัติแล้วเท่านั้น'));
            }

            if ($locked->finance_review_status === 'paid' || $locked->credit_applied_to_payroll) {
                throw new InvalidArgumentException(__('ไม่สามารถแจ้งผลตรวจนับไม่ตรงได้ เนื่องจากรายการนี้จ่ายเงิน/หักกลบเครดิตเรียบร้อยแล้ว'));
            }

            if ($locked->finance_review_status === 'payment_pending') {
                throw new InvalidArgumentException(__('การเงินรอยืนยันผลการจ่ายอยู่ ต้องทราบผลก่อนจึงจะแก้รายการได้'));
            }
            $locked->intake_counted_qty = $countedQty;
            $locked->intake_condition = $condition;

            // ไม่เปลี่ยนรายการที่อนุมัติ: บันทึกผลแก้ แล้วตรวจนับอีกครั้ง ยอดรับเข้าเดิมไม่ต้องกลับรายการ
            $netReceivedQty = $returnToSentBack ? $this->getNetReceivedQty((int) $locked->id) : 0;
            if ($netReceivedQty > 0 && $locked->second_hand_stock_item_id) {
                $reversal = $this->stockMovementService->issue(
                    (int) $locked->second_hand_stock_item_id,
                    $netReceivedQty,
                    'กลับรายการรับเข้าชุดมือสอง (ตรวจนับไม่ตรง) ' . $locked->return_no . ': ' . $trimmed,
                    (int) $locked->parent_id,
                    $userId,
                    null,
                    'URN-REV ' . $locked->return_no
                );

                if (Schema::hasColumn('stock_movements', 'reference_type')) {
                    $reversal->setAttribute('reference_type', 'uniform_return');
                    $reversal->setAttribute('reference_id', $locked->id);
                    $reversal->save();
                }
            }

            if (Schema::hasColumn('uniform_returns', 'warehouse_intake_status')) {
                $locked->warehouse_intake_status = 'discrepancy';
            }
            $locked->warehouse_verified_by = $userId;
            $locked->warehouse_verified_at = now();

            if ($returnToSentBack) {
                $locked->approval_status = 'sent_back';
                $locked->sendback_reason = '[คลังตรวจนับไม่ตรง] ' . $trimmed;
            }

            $locked->notes = trim(($locked->notes ? $locked->notes . "\n" : '') . ($returnToSentBack ? '[คลังแจ้งตรวจนับไม่ตรง] ' : '[แก้ผลต่างแล้ว รอตรวจนับอีกครั้ง] ') . $trimmed);
            $locked->save();
            if ($returnToSentBack) {
                $this->notifyEmployee($locked, 'คำขอรับซื้อคืนถูกส่งกลับแก้ไข', 'คลังตรวจนับไม่ตรง เหตุผล: ' . $trimmed . ' กรุณาแก้ไขและส่งคำขอใหม่');
            }

            return $locked->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
        }, 3);
    }

    /**
     * Flow 03 Wave 6 Stage 5: Finance review & payout settlement (requires Stage 4 intake, the only payout channel).
     */
    public function processFinancePayout(
        UniformReturn $return,
        string $action,
        ?string $paymentInfo,
        ?UploadedFile $proof,
        int $userId,
        bool $returnToWarehouse = false,
        ?float $paidAmount = null
    ): UniformReturn {
        if (!in_array($action, ['fix_required', 'payment_pending', 'failed', 'paid'], true)) {
            throw new InvalidArgumentException(__('สถานะการจ่ายเงินไม่ถูกต้อง'));
        }

        return DB::transaction(function () use ($return, $action, $paymentInfo, $proof, $userId, $returnToWarehouse, $paidAmount) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);

            if ($locked->approval_status !== 'approved') {
                throw new InvalidArgumentException(__('รายการต้องได้รับการอนุมัติก่อนดำเนินการจ่ายเงิน'));
            }

            if ($locked->warehouse_intake_status !== 'received') {
                throw new InvalidArgumentException(__('ฝ่ายคลังต้องตรวจนับและรับเข้าสต็อกมือสองก่อนจึงจะดำเนินการจ่ายเงินได้'));
            }

            if ($locked->finance_review_status === 'paid') {
                throw new InvalidArgumentException(__('รายการนี้บันทึกการจ่ายเงินเรียบร้อยแล้ว (ป้องกันการจ่ายซ้ำ)'));
            }

            // ส่งจ่ายไปแล้วแต่ยังไม่รู้ผล ต้องตรวจจนรู้ว่าสำเร็จหรือไม่ก่อนทำขั้นอื่น เพื่อไม่ให้จ่ายซ้ำ
            if ($locked->finance_review_status === 'payment_pending' && !in_array($action, ['paid', 'failed'], true)) {
                throw new InvalidArgumentException(__('รายการนี้รอยืนยันผลการจ่าย กรุณาบันทึกผลว่าจ่ายแล้วหรือจ่ายไม่สำเร็จก่อน'));
            }
            if ($action === 'failed' && trim((string) $paymentInfo) === '') {
                throw new InvalidArgumentException(__('กรุณาระบุเหตุผลที่จ่ายไม่สำเร็จ'));
            }

            // รายการเก่าที่เคยกดหักกลบไม่เคยลดยอดในเงินเดือนจริง การเงินต้องระบุรายละเอียดหลังตรวจว่าพนักงานยังไม่ได้รับเงิน
            if ($locked->credit_applied_to_payroll && $action === 'paid' && trim((string) $paymentInfo) === '') {
                throw new InvalidArgumentException(__('รายการนี้เคยกดหักกลบเครดิต กรุณาตรวจว่าพนักงานยังไม่ได้รับเงิน แล้วระบุรายละเอียดการจ่ายเงิน'));
            }

            if ($action === 'paid') {
                if (!$proof && !$locked->finance_payment_proof) {
                    throw new InvalidArgumentException(__('กรุณาแนบหลักฐานการจ่ายเงิน'));
                }
                if ($paidAmount === null || abs($paidAmount - (float) $locked->credit_amount) > 0.009) {
                    throw new InvalidArgumentException(__('ยอดที่จ่ายจริงต้องตรงกับยอดที่อนุมัติ :amount บาท', ['amount' => number_format((float) $locked->credit_amount, 2)]));
                }
                $locked->finance_paid_amount = $paidAmount;
            }

            $locked->finance_review_status = $action;
            if ($paymentInfo !== null && trim($paymentInfo) !== '') {
                $locked->finance_payment_info = trim($paymentInfo);
            }
            if ($proof instanceof UploadedFile) {
                $locked->finance_payment_proof = $proof->store('warehouse/uniform_payouts', 'public');
            }
            if ($action === 'fix_required' && $returnToWarehouse && Schema::hasColumn('uniform_returns', 'warehouse_intake_status')) {
                $locked->warehouse_intake_status = 'pending';
            }
            if ($action === 'paid') {
                $locked->finance_paid_at = now();
                $locked->finance_paid_by = $userId;
                $locked->accounting_status = 'settled';
            }

            $locked->save();
            if ($action === 'paid') {
                $this->notifyEmployee($locked, 'จ่ายเงินรับซื้อคืนชุดแล้ว', 'จ่ายเงิน ' . number_format((float) $locked->finance_paid_amount, 2) . ' บาทแล้ว');
            } elseif ($action === 'fix_required') {
                $this->notifyPermission($locked, 'manage stock', 'การเงินพักจ่ายรับซื้อคืน', 'การเงินพักจ่าย กรุณาตรวจสอบ: ' . $locked->finance_payment_info);
            }

            return $locked->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
        }, 3);
    }

    /** Flow 03.2: คลังคืนชุดให้พนักงานหลังไม่ผ่านตรวจ ไม่ตกลง หรือไม่อนุมัติ */
    public function returnItemToEmployee(UniformReturn $return, int $userId, ?string $note = null): UniformReturn
    {
        return DB::transaction(function () use ($return, $userId, $note) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);
            if ($locked->item_return_status !== 'pending') {
                throw new InvalidArgumentException(__('รายการนี้ไม่มีชุดที่รอคืนพนักงาน'));
            }
            if ((int) $locked->guard_user_id === $userId) {
                throw new InvalidArgumentException(__('พนักงานเจ้าของชุดบันทึกคืนชุดให้ตนเองไม่ได้'));
            }
            $locked->update([
                'item_return_status' => 'returned',
                'warehouse_intake_status' => 'returned_to_employee',
                'item_returned_by' => $userId,
                'item_returned_at' => now(),
                'item_return_note' => trim((string) $note) ?: null,
            ]);
            $this->notifyEmployee($locked, 'คลังคืนชุดให้แล้ว', 'คลังบันทึกคืนชุดแล้ว กรุณาตรวจชุด แล้วกดรับทราบเพื่อปิดคำขอ');

            return $locked;
        }, 3);
    }

    /** Flow 03.2: พนักงานรับชุดคืนและรับทราบเหตุผล คำขอปิดที่ขั้นนี้ */
    public function acknowledgeItemReturn(UniformReturn $return, int $userId, ?UploadedFile $proof = null): UniformReturn
    {
        return DB::transaction(function () use ($return, $userId, $proof) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);
            if ($locked->item_return_status !== 'returned') {
                throw new InvalidArgumentException(__('ต้องรอคลังบันทึกคืนชุดก่อนจึงจะรับทราบได้'));
            }
            // ข้อ 15: เฉพาะพนักงานเจ้าของคำขอเท่านั้นที่รับทราบการคืนชุดได้ (ห้ามทำแทนแม้มีหลักฐาน)
            if ((int) $locked->guard_user_id !== $userId) {
                throw new InvalidArgumentException(__('เฉพาะพนักงานเจ้าของคำขอเท่านั้นที่สามารถกดรับทราบการคืนชุดได้'));
            }
            $locked->update([
                'item_return_status' => 'acknowledged',
                'item_return_ack_by' => $userId,
                'item_return_ack_at' => now(),
            ]);
            $this->notifyUser((int) $locked->item_returned_by, $locked, 'พนักงานรับชุดคืนแล้ว', 'พนักงานรับชุดคืนและรับทราบเหตุผลแล้ว ปิดคำขอ');

            return $locked;
        }, 3);
    }

    public function rejectBuyback(UniformReturn $return, int $approverId, string $reason): UniformReturn
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException(__('กรุณาระบุเหตุผลการไม่อนุมัติรับซื้อคืน'));
        }

        return DB::transaction(function () use ($return, $approverId, $trimmed) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);
            if ($locked->approval_status !== 'pending') {
                throw new InvalidArgumentException(__('รายการคืนชุดนี้ไม่ได้อยู่ในสถานะรออนุมัติ'));
            }

            if ($locked->employee_agreed !== true) {
                throw new InvalidArgumentException(__('พนักงานต้องยืนยันตกลงขายคืนในขั้นที่ 2 ก่อนจึงจะพิจารณาอนุมัติหรือไม่อนุมัติได้'));
            }

            $this->assertApproverSeparationOfDuties($locked, $approverId);

            $locked->approval_status = 'rejected';
            $locked->approved_by = $approverId;
            $locked->approved_at = now();
            $locked->rejection_reason = $trimmed;
            $locked->credit_amount = 0;
            $locked->item_return_status = 'pending';
            $locked->save();
            $this->notifyPermission($locked, 'manage stock', 'รอคืนชุดให้พนักงาน', 'ไม่ได้รับอนุมัติ กรุณาคืนชุดให้พนักงานและบันทึกในระบบ');
            $this->notifyEmployee($locked, 'คำขอขายคืนชุดไม่ได้รับอนุมัติ', 'ไม่ได้รับอนุมัติ เหตุผล: ' . $trimmed . ' กรุณารับชุดคืนจากคลัง');

            return $locked;
        }, 3);
    }

    /**
     * ข้อ 17: การเงินบันทึกกรณีจ่ายเงินพนักงานผิดยอดหรือผิดคน พร้อมหลักฐานและวิธีแก้ แล้วปิดรายการ
     * ไม่ลบ/ทับรายการแก้ไขเดิม และไม่โอนเงินหรือหักเงินเดือนคืนอัตโนมัติ
     *
     * @param  array{error_type: string, actual_paid_amount: float|int|string, actual_payee?: ?string, remedy: string}  $data
     */
    public function recordPayoutCorrection(
        UniformReturn $return,
        array $data,
        ?UploadedFile $evidence,
        int $userId
    ): UniformReturnPayoutCorrection {
        $errorType = (string) ($data['error_type'] ?? '');
        if (!in_array($errorType, ['wrong_amount', 'wrong_person', 'both'], true)) {
            throw new InvalidArgumentException(__('ประเภทความผิดพลาดการจ่ายไม่ถูกต้อง'));
        }

        $remedy = trim((string) ($data['remedy'] ?? ''));
        if ($remedy === '') {
            throw new InvalidArgumentException(__('กรุณาระบุวิธีการแก้ไข'));
        }

        if (!$evidence instanceof UploadedFile) {
            throw new InvalidArgumentException(__('กรุณาแนบหลักฐานการจ่ายและแก้ไข'));
        }

        if (!isset($data['actual_paid_amount']) || !is_numeric($data['actual_paid_amount']) || (float) $data['actual_paid_amount'] < 0) {
            throw new InvalidArgumentException(__('กรุณาระบุยอดเงินที่จ่ายจริงให้ถูกต้อง'));
        }
        $actualPaidAmount = round((float) $data['actual_paid_amount'], 2);

        $actualPayee = trim((string) ($data['actual_payee'] ?? ''));
        if (in_array($errorType, ['wrong_person', 'both'], true) && $actualPayee === '') {
            throw new InvalidArgumentException(__('กรณีจ่ายผิดคน กรุณาระบุชื่อผู้รับเงินจริง'));
        }

        $storedPath = null;
        try {
            return DB::transaction(function () use ($return, $errorType, $actualPaidAmount, $actualPayee, $remedy, $evidence, $userId, &$storedPath) {
                $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);

                if (!in_array($locked->finance_review_status, ['payment_pending', 'paid'], true)) {
                    throw new InvalidArgumentException(__('บันทึกการแก้ไขการจ่ายได้เฉพาะรายการที่รอยืนยันผลการจ่ายหรือจ่ายเงินแล้วเท่านั้น'));
                }
                if ((int) $locked->guard_user_id === $userId) {
                    throw new InvalidArgumentException(__('การเงินที่เป็นเจ้าของคำขอเองไม่สามารถบันทึกการแก้ไขการจ่ายได้'));
                }

                $approvedAmount = round((float) ($locked->credit_amount ?: $locked->refund_amount), 2);
                if (in_array($errorType, ['wrong_amount', 'both'], true) && abs($actualPaidAmount - $approvedAmount) <= 0.009) {
                    throw new InvalidArgumentException(__('กรณีจ่ายผิดยอด ยอดที่จ่ายจริงต้องไม่เท่ากับยอดที่อนุมัติ'));
                }

                $storedPath = $evidence->store('warehouse/uniform_payout_corrections', 'public');

                $correction = UniformReturnPayoutCorrection::create([
                    'parent_id' => $locked->parent_id,
                    'uniform_return_id' => $locked->id,
                    'error_type' => $errorType,
                    'approved_amount' => $approvedAmount,
                    'actual_paid_amount' => $actualPaidAmount,
                    'actual_payee' => $actualPayee !== '' ? $actualPayee : null,
                    'remedy' => $remedy,
                    'evidence_path' => $storedPath,
                    'recorded_by' => $userId,
                    'recorded_at' => now(),
                ]);

                // ถ้ามาจาก payment_pending ตั้งค่าจ่ายเริ่มต้นด้วย; ถ้าเคย paid แล้วเก็บค่าเดิมไว้ไม่ทับ
                if ($locked->finance_review_status === 'payment_pending') {
                    $locked->finance_paid_at = now();
                    $locked->finance_paid_by = $userId;
                    $locked->finance_paid_amount = $actualPaidAmount;
                }
                $locked->finance_review_status = 'paid';
                $locked->accounting_status = 'settled';
                $locked->save();

                $typeLabel = UniformReturnPayoutCorrection::$errorTypes[$errorType] ?? $errorType;
                $this->notifyEmployee(
                    $locked,
                    'แจ้งผลแก้ไขการจ่ายเงินรับซื้อคืนชุด',
                    sprintf('การเงินบันทึกการแก้ไขการจ่าย (%s) ยอดจ่ายจริง %s บาท วิธีแก้: %s', $typeLabel, number_format($actualPaidAmount, 2), $remedy)
                );

                return $correction;
            }, 3);
        } catch (\Throwable $e) {
            if ($storedPath) {
                Storage::disk('public')->delete($storedPath);
            }
            throw $e;
        }
    }

    /**
     * Enforce Separation of Duties (SoD): maker, proposer, and the returning employee
     * cannot approve, send back, or reject their own buyback request.
     *
     * @throws InvalidArgumentException
     */
    protected function assertApproverSeparationOfDuties(UniformReturn $locked, int $approverId): void
    {
        if (
            ($locked->proposed_by !== null && (int) $locked->proposed_by === $approverId)
            || ($locked->created_by !== null && (int) $locked->created_by === $approverId)
            || ($locked->revised_by !== null && (int) $locked->revised_by === $approverId)
        ) {
            throw new InvalidArgumentException(__('ผู้จัดทำรายการไม่สามารถอนุมัติ ส่งกลับ หรือปฏิเสธรายการของตนเองได้'));
        }

        if ($locked->guard_user_id !== null && (int) $locked->guard_user_id === $approverId) {
            throw new InvalidArgumentException(__('พนักงานเจ้าของรายการไม่สามารถอนุมัติ ส่งกลับ หรือปฏิเสธคำขอรับซื้อคืนของตนเองได้'));
        }
    }
}

<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\StockRequisition;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class WarehouseApprovalGuardService
{
    /**
     * Slot => signed_by column mapping per document model class.
     *
     * @var array<class-string<Model>, array<string, string>>
     */
    private const SLOT_COLUMN_MAP = [
        PurchaseRequest::class => [
            'preparer' => 'preparer_signed_by',
            'reviewer' => 'reviewer_signed_by',
            'approver' => 'approver_signed_by',
        ],
        PurchaseOrder::class => [
            'order_approver' => 'order_approver_signed_by',
        ],
        StockRequisition::class => [
            'requester' => 'requester_signed_by',
            'recorder' => 'recorder_signed_by',
            'approver_disburse' => 'approver_disburse_signed_by',
        ],
    ];

    /**
     * Slots that require Maker ≠ Approver (cannot be signed by document creator).
     *
     * @var list<string>
     */
    private const APPROVAL_SLOTS = [
        'reviewer',
        'approver',
        'order_approver',
        'approver_disburse',
    ];

    /**
     * Verify that the given user is allowed to sign the specified slot on the document.
     *
     * @throws InvalidArgumentException
     */
    public function assertCanSign(
        Model $doc,
        string $slot,
        int $userId,
        ?string $requiredPermission = null
    ): void {
        if ($requiredPermission !== null && $requiredPermission !== '') {
            $user = User::find($userId);
            if (!$user || !$user->can($requiredPermission)) {
                throw new InvalidArgumentException(__('คุณไม่มีสิทธิ์ดำเนินการรายการนี้'));
            }
        }

        if (in_array($slot, self::APPROVAL_SLOTS, true)) {
            $createdBy = $doc->getAttribute('created_by');
            if ($createdBy !== null && (int) $createdBy === $userId) {
                throw new InvalidArgumentException(__('ผู้จัดทำเอกสารไม่สามารถอนุมัติรายการของตนเองได้'));
            }
        }

        $slotMap = $this->getSlotMap($doc);
        if (!array_key_exists($slot, $slotMap)) {
            throw new InvalidArgumentException(__('ไม่พบช่องลงนามสำหรับเอกสารนี้'));
        }

        foreach ($slotMap as $otherSlot => $column) {
            if ($otherSlot === $slot) {
                continue;
            }
            $existingSigner = $doc->getAttribute($column);
            if ($existingSigner !== null && (int) $existingSigner === $userId) {
                throw new InvalidArgumentException(__('คุณลงนามในเอกสารนี้แล้ว ต้องให้คนอื่นลงนามช่องนี้'));
            }
        }
    }

    /**
     * Set the mapped *_signed_by column on the document when the column exists.
     */
    public function recordSigner(Model $doc, string $slot, int $userId): void
    {
        $slotMap = $this->getSlotMap($doc);
        if (!array_key_exists($slot, $slotMap)) {
            throw new InvalidArgumentException(__('ไม่พบช่องลงนามสำหรับเอกสารนี้'));
        }

        $column = $slotMap[$slot];
        $table = $doc->getTable();
        if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
            $doc->setAttribute($column, $userId);
        }
        $dateColumn = str_replace('_signed_by', '_signed_at', $column);
        if ($dateColumn !== $column && Schema::hasColumn($table, $dateColumn)) {
            $doc->setAttribute($dateColumn, now());
        }
    }

    /**
     * Return the slot => column mapping for the given document model.
     *
     * @return array<string, string>
     */
    public function getSlotMap(Model $doc): array
    {
        $class = get_class($doc);

        if (isset(self::SLOT_COLUMN_MAP[$class])) {
            return self::SLOT_COLUMN_MAP[$class];
        }

        foreach (self::SLOT_COLUMN_MAP as $mappedClass => $slots) {
            if ($doc instanceof $mappedClass) {
                return $slots;
            }
        }

        throw new InvalidArgumentException(__('ไม่พบช่องลงนามสำหรับเอกสารนี้'));
    }
}

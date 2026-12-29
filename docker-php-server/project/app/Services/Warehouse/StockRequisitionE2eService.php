<?php

namespace App\Services\Warehouse;

use App\Models\PurchaseRequest;
use App\Models\StockRequisition;
use App\Services\StockRequisitionE2eService as CoreStockRequisitionE2eService;
use InvalidArgumentException;

/**
 * Thin adapter over App\Services\StockRequisitionE2eService so Mobile API and Web
 * execute the exact same Flow 01 E2E logic and standardized discrepancy_status ('open').
 */
class StockRequisitionE2eService
{
    public const DISCREPANCY_SHORT = CoreStockRequisitionE2eService::DISCREPANCY_SHORT;
    public const DISCREPANCY_SHORTAGE = CoreStockRequisitionE2eService::DISCREPANCY_SHORTAGE;
    public const DISCREPANCY_WRONG_ITEM = CoreStockRequisitionE2eService::DISCREPANCY_WRONG_ITEM;
    public const DISCREPANCY_BOTH = CoreStockRequisitionE2eService::DISCREPANCY_BOTH;

    public static array $discrepancyTypeLabels = [
        self::DISCREPANCY_SHORT => 'ได้รับสินค้าไม่ครบตามใบเบิก',
        self::DISCREPANCY_SHORTAGE => 'ได้รับสินค้าไม่ครบตามใบเบิก',
        self::DISCREPANCY_WRONG_ITEM => 'ได้รับสินค้าผิดรายการ',
        self::DISCREPANCY_BOTH => 'ได้รับไม่ครบและไม่ตรงรายการ',
    ];

    public function __construct(
        protected CoreStockRequisitionE2eService $coreService
    ) {
    }

    public function notifySubmitted(StockRequisition $requisition): void
    {
        $this->coreService->notifySubmitted($requisition);
    }

    public function submit(StockRequisition $requisition, \App\Models\User $user): StockRequisition
    {
        return $this->coreService->submit($requisition, $user);
    }

    public function staffApprove(StockRequisition $requisition, int $userId, ?string $signature = null, ?string $note = null): StockRequisition
    {
        return $this->coreService->staffApprove($requisition, $userId, $signature, $note);
    }

    public function headApprove(
        StockRequisition $requisition,
        int $userId,
        ?string $signature = null,
        ?float $overrideThreshold = null,
        ?string $note = null
    ): StockRequisition {
        return $this->coreService->headApprove($requisition, $userId, $signature, $overrideThreshold, $note);
    }

    public function executiveApprove(
        StockRequisition $requisition,
        int $userId,
        ?string $signature = null,
        ?string $note = null
    ): StockRequisition {
        return $this->coreService->executiveApprove($requisition, $userId, $signature, $note);
    }

    public function reject(StockRequisition $requisition, int $userId, string $reason): StockRequisition
    {
        return $this->coreService->reject($requisition, $userId, $reason);
    }

    public function disburse(
        StockRequisition $requisition,
        int $userId,
        ?array $qtyByItemId = null,
        ?string $deliveryMethod = null
    ): StockRequisition {
        return $this->coreService->disburse($requisition, $userId, $qtyByItemId, $deliveryMethod);
    }

    /**
     * Confirm that the requester received the dispatched items completely.
     *
     * @throws InvalidArgumentException
     */
    public function confirmReceipt(StockRequisition $requisition, int $userId): StockRequisition
    {
        return $this->coreService->confirmReceipt($requisition, $userId);
    }

    /**
     * Report a discrepancy (shortage or wrong_item) on a dispatched requisition.
     * Preserves legacy Mobile parameter order and delegates to the unified core service.
     *
     * @throws InvalidArgumentException
     */
    public function reportDiscrepancy(
        StockRequisition $requisition,
        string $discrepancyType,
        string $discrepancyNotes,
        int $userId,
        $discrepancyReceivedItems = null,
        array $receivedQtyByItemId = []
    ): StockRequisition {
        return $this->coreService->reportDiscrepancy(
            $requisition,
            $userId,
            $discrepancyType,
            $receivedQtyByItemId,
            $discrepancyNotes,
            $discrepancyReceivedItems
        );
    }

    public function resolveDiscrepancy(
        StockRequisition $requisition,
        int $userId,
        string $resolutionAction,
        ?string $notes = null
    ): StockRequisition {
        return $this->coreService->resolveDiscrepancy($requisition, $userId, $resolutionAction, $notes);
    }

    public function createShortagePrFromRequisition(StockRequisition $requisition, int $userId): PurchaseRequest
    {
        return $this->coreService->createShortagePrFromRequisition($requisition, $userId);
    }

    public function confirmPayrollDeductionAndNotify(
        StockRequisition $requisition,
        int $userId,
        string $payrollPeriod
    ): StockRequisition {
        return $this->coreService->confirmPayrollDeductionAndNotify($requisition, $userId, $payrollPeriod);
    }
}

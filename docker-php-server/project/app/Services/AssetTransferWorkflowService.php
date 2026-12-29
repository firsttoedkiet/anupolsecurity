<?php

namespace App\Services;

use App\Models\AssetTransfer;
use App\Models\UnitAssetRegister;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Flow 04 E2E Service: OP Return & Transfer Workflow for Unit Assets
 * Request -> Schedule/Handover (Serial + Condition) -> Warehouse Verify Match
 * -> Exception Review (if missing/damaged) -> Warehouse (Available/Repair) or New Site Custodian -> Close
 */
class AssetTransferWorkflowService
{
    public function createRequest(
        UnitAssetRegister $register,
        array $data,
        int $parentId,
        int $requestedBy
    ): AssetTransfer {
        $destinationType = (string) ($data['destination_type'] ?? 'site');
        if (!in_array($destinationType, ['warehouse', 'site'], true)) {
            throw new InvalidArgumentException(__('ประเภทปลายทางต้องเป็นคลังหรือหน่วยงาน'));
        }

        $transferType = (string) ($data['transfer_type'] ?? ($destinationType === 'warehouse' ? AssetTransfer::TYPE_WITHDRAW : AssetTransfer::TYPE_MOVE));
        if (!array_key_exists($transferType, AssetTransfer::$types)) {
            throw new InvalidArgumentException(__('ประเภทการย้าย/คืนอุปกรณ์ไม่ถูกต้อง'));
        }

        return DB::transaction(function () use ($register, $data, $parentId, $requestedBy, $destinationType, $transferType) {
            $count = AssetTransfer::where('parent_id', $parentId)->count() + 1;
            $requestNo = 'ATR-' . date('Ym') . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);

            return AssetTransfer::create([
                'parent_id' => $parentId,
                'request_no' => $requestNo,
                'unit_asset_register_id' => $register->id,
                'transfer_type' => $transferType,
                'status' => 'requested',
                'from_client_location_id' => $data['from_client_location_id'] ?? $register->client_location_id,
                'to_client_location_id' => $destinationType === 'site' ? ($data['to_client_location_id'] ?? null) : null,
                'transfer_date' => $data['transfer_date'] ?? now()->toDateString(),
                'scheduled_date' => $data['scheduled_date'] ?? null,
                'destination_type' => $destinationType,
                'reason' => $data['reason'] ?? null,
                'requested_by' => $requestedBy,
                'transferred_by' => $requestedBy,
            ]);
        }, 3);
    }

    public function handOver(AssetTransfer $transfer, array $data, int $userId): AssetTransfer
    {
        return DB::transaction(function () use ($transfer, $data, $userId) {
            $locked = AssetTransfer::lockForUpdate()->findOrFail($transfer->id);
            if (!in_array($locked->status, ['requested', 'scheduled'], true)) {
                throw new InvalidArgumentException(__('สถานะรายการไม่พร้อมสำหรับการส่งมอบจากหน้างาน'));
            }

            $locked->serial_numbers = $data['serial_numbers'] ?? $locked->serial_numbers;
            $locked->condition_notes = $data['condition_notes'] ?? $locked->condition_notes;
            $locked->handed_over_by = $userId;
            $locked->handed_over_at = now();
            $locked->status = 'handed_over';
            $locked->save();

            return $locked;
        }, 3);
    }

    public function receiveAndVerify(AssetTransfer $transfer, array $data, int $userId): AssetTransfer
    {
        return DB::transaction(function () use ($transfer, $data, $userId) {
            $locked = AssetTransfer::with('register')->lockForUpdate()->findOrFail($transfer->id);
            if ($locked->status !== 'handed_over') {
                throw new InvalidArgumentException(__('ต้องรอฝ่ายปฏิบัติการส่งมอบอุปกรณ์ก่อนทำการตรวจรับ'));
            }

            $isMatched = (bool) ($data['is_matched'] ?? true);
            $locked->is_matched = $isMatched;
            $locked->received_by = $userId;
            $locked->received_at = now();

            if (!$isMatched) {
                $notes = trim((string) ($data['exception_notes'] ?? ''));
                if ($notes === '') {
                    throw new InvalidArgumentException(__('กรุณาระบุรายละเอียดอุปกรณ์ขาด/ชำรุด/ไม่ตรงรายการ'));
                }
                $locked->exception_notes = $notes;
                $locked->status = 'exception';
                $locked->save();

                return $locked;
            }

            $this->finalizeDestination($locked, $data, $userId);
            $locked->status = 'completed';
            $locked->save();

            return $locked->fresh('register');
        }, 3);
    }

    public function resolveException(
        AssetTransfer $transfer,
        string $resolution,
        ?string $warehouseCondition,
        int $userId
    ): AssetTransfer {
        $trimmed = trim($resolution);
        if ($trimmed === '') {
            throw new InvalidArgumentException(__('กรุณาระบุผลการพิจารณาจัดการกรณีสูญหายหรือชำรุด'));
        }

        return DB::transaction(function () use ($transfer, $trimmed, $warehouseCondition, $userId) {
            $locked = AssetTransfer::with('register')->lockForUpdate()->findOrFail($transfer->id);
            if ($locked->status !== 'exception') {
                throw new InvalidArgumentException(__('รายการนี้ไม่ได้อยู่ในสถานะรอพิจารณาความผิดปกติ'));
            }

            $locked->exception_resolution = $trimmed;
            $this->finalizeDestination($locked, ['warehouse_condition' => $warehouseCondition], $userId);
            $locked->status = 'completed';
            $locked->save();

            return $locked->fresh('register');
        }, 3);
    }

    protected function finalizeDestination(AssetTransfer $locked, array $data, int $userId): void
    {
        $register = $locked->register;
        if (!$register) {
            return;
        }

        if ($locked->destination_type === 'warehouse') {
            $cond = (string) ($data['warehouse_condition'] ?? 'available');
            if (!in_array($cond, ['available', 'repair'], true)) {
                $cond = 'available';
            }
            $locked->warehouse_condition = $cond;
            $register->client_location_id = null;
            $register->save();
        } else {
            if ($locked->to_client_location_id) {
                $register->client_location_id = $locked->to_client_location_id;
                $register->save();
            }
            $locked->custodian_confirmed_by = $data['custodian_confirmed_by'] ?? $userId;
            $locked->custodian_confirmed_at = now();
        }
    }
}

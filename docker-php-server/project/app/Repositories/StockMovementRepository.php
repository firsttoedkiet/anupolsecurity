<?php

namespace App\Repositories;

use App\Models\StockItem;
use App\Models\StockMovement;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class StockMovementRepository
{
    public function paginateFiltered(Request $request, int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        $query = StockMovement::with([
            'stockItem.category',
            'stockItem.warehouse',
            'toWarehouse',
            'toStockItem',
            'creator',
            'goodsReceipt.purchaseOrder',
            'stockRequisition.requester',
        ])
            ->where('parent_id', $parentId);

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('warehouse_id')) {
            $whId = $request->warehouse_id;
            $query->where(function ($q) use ($whId) {
                $q->whereHas('stockItem', fn ($sq) => $sq->where('warehouse_id', $whId))
                    ->orWhere('to_warehouse_id', $whId);
            });
        }

        if (array_key_exists((string) $request->stock_condition, StockItem::$conditions)) {
            $query->whereHas('stockItem', fn ($q) => $q->condition($request->stock_condition));
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function findWithRelationsForParent(int $id, int $parentId): ?StockMovement
    {
        return StockMovement::query()
            ->with([
                'stockItem.category',
                'stockItem.warehouse',
                'toWarehouse',
                'toStockItem',
                'creator',
                'goodsReceipt.purchaseOrder',
                'stockRequisition.requester',
            ])
            ->where('parent_id', $parentId)
            ->find($id);
    }

    public function findWithRelationsForParentOrFail(int $id, int $parentId): StockMovement
    {
        $movement = $this->findWithRelationsForParent($id, $parentId);
        if ($movement === null) {
            abort(404);
        }

        return $movement;
    }

    public function stockItemsForMovementForm(int $parentId): Collection
    {
        return StockItem::with(['category', 'warehouse'])
            ->where('parent_id', $parentId)
            ->whereNotNull('warehouse_id')
            ->orderBy('name')
            ->get();
    }
}

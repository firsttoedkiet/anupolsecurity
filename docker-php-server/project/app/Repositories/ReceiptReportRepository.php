<?php

namespace App\Repositories;

use App\Models\Receipt;
use Illuminate\Support\Collection;

class ReceiptReportRepository
{
    /**
     * ดึงข้อมูล Receipt สำหรับรายงานการวางบิล
     *
     * @param  array{parent_id: int, start_date?: string, end_date?: string, client_id?: int|null}  $params
     * @return Collection<int, Receipt>
     */
    public function getForReport(array $params): Collection
    {
        $query = Receipt::with(['items.invoiceNew', 'items.children', 'client'])
            ->where('parent_id', $params['parent_id'])
            ->orderBy('receipt_date')
            ->orderBy('id');

        if (!empty($params['receive_month']) && !empty($params['receive_year'])) {
            $query->whereMonth('receipt_date', (int) $params['receive_month'])
                ->whereYear('receipt_date', (int) $params['receive_year']);
        } else {
            if (!empty($params['start_date'])) {
                $query->whereDate('receipt_date', '>=', $params['start_date']);
            }
            if (!empty($params['end_date'])) {
                $query->whereDate('receipt_date', '<=', $params['end_date']);
            }
        }

        if (!empty($params['client_id'])) {
            $query->where('client_id', $params['client_id']);
        }

        if (!empty($params['payment_status'])) {
            $query->where('status', $params['payment_status']);
        }

        return $query->get();
    }
}

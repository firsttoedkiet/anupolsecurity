{{-- Flow 01 "เตรียมอุปกรณ์และใบส่งมอบ": แผ่นใบเบิกพร้อมลายเซ็นผู้อนุมัติพิมพ์ต่อท้ายแผ่นนี้ --}}
@php
    $isIssued = $req->disbursed_at !== null;
    $reqSigners = app(\App\Services\Warehouse\RequisitionSigners::class)->for($req);
    $dnSigners = [];
    if (isset($reqSigners['head'])) {
        $dnSigners[] = array_merge($reqSigners['head'], ['label' => __('หัวหน้าคลัง (ผู้อนุมัติ)')]);
    }
    if (isset($reqSigners['executive'])) {
        $dnSigners[] = array_merge($reqSigners['executive'], ['label' => __('ผู้บริหาร (ผู้อนุมัติ)')]);
    }
    $dnSigners[] = array_merge($reqSigners['disburser'], ['label' => __('ผู้ส่งมอบ')]);
    // ยังไม่ยืนยันรับในระบบ เว้นช่องไว้ให้เซ็นบนกระดาษ
    $dnSigners[] = app(\App\Services\Warehouse\RequisitionSigners::class)->receiver($req) ?? ['label' => __('ผู้รับของ'), 'src' => null, 'name' => $req->receiver?->name ?? $req->requester_name, 'at' => $req->received_at];
@endphp
<div class="sr-page" style="page-break-after: always; break-after: page;">
    @include('partials.print-company-letterhead', ['letterheadRowClass' => 'row align-items-start mb-2 pb-2 print-header'])
    <div class="sr-paper">
        <h3 class="sr-title">{{ __('ใบส่งมอบอุปกรณ์') }}</h3>
        <div class="sr-row">
            <span class="sr-label">{{ __('อ้างอิงใบเบิกเลขที่') }}</span>
            <span class="sr-value flex-grow">{{ $req->requisition_no }}</span>
            <span class="sr-label">{{ __('วันที่ส่งมอบ') }}</span>
            <span class="sr-value w-md">{{ $isIssued ? btDate($req->disbursed_at) : '' }}</span>
        </div>
        <div class="sr-row">
            <span class="sr-label">{{ __('ส่งมอบให้') }}</span>
            <span class="sr-value flex-grow">{{ $req->requester_name ?? $req->requester?->name }}</span>
            <span class="sr-label">{{ __('สังกัด') }}</span>
            <span class="sr-value flex-grow">{{ $req->requester_affiliation ?? '-' }}</span>
        </div>
        <div class="sr-row">
            <span class="sr-label">{{ __('จากคลัง') }}</span>
            <span class="sr-value flex-grow">{{ $req->warehouse?->name ?? '-' }}</span>
            <span class="sr-label">{{ __('ช่องทางจัดส่ง') }}</span>
            <span class="sr-value flex-grow">{{ $req->delivery_method ? __(\App\Models\StockRequisition::$deliveryMethods[$req->delivery_method] ?? $req->delivery_method) : '' }}</span>
        </div>
        <table class="sr-items-table">
            <thead>
                <tr>
                    <th style="width:6%">{{ __('ลำดับ') }}</th>
                    <th style="width:16%">{{ __('รหัสวัสดุ') }}</th>
                    <th>{{ __('รายการ') }}</th>
                    <th style="width:11%">{{ __('จำนวนที่เบิก') }}</th>
                    <th style="width:11%">{{ __('จำนวนที่ส่งมอบ') }}</th>
                    <th style="width:9%">{{ __('หน่วย') }}</th>
                    <th style="width:18%">{{ __('หมายเหตุ') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($req->items as $item)
                    <tr>
                        <td class="sr-text-center">{{ $loop->iteration }}</td>
                        <td>{{ $item->stockItem?->equipment_code }}</td>
                        <td>{{ $item->stockItem?->name }} @if ($item->stockItem?->size)({{ $item->stockItem->size }})@endif</td>
                        <td class="sr-text-center">{{ number_format($item->quantity) }}</td>
                        {{-- ก่อนจ่ายเว้นว่างให้คลังกรอกตามที่จัดได้จริง --}}
                        <td class="sr-text-center">{{ $isIssued ? number_format($req->issuedQtyFor($item)) : '' }}</td>
                        <td class="sr-text-center">{{ $item->unit ?? __('ชิ้น') }}</td>
                        <td>
                            {{ $item->remark ?? '-' }}
                            @if ($req->status === 'partially_disbursed' && (int) $item->quantity > $req->issuedQtyFor($item))
                                ({{ __('รอส่งเพิ่ม') }} {{ (int) $item->quantity - $req->issuedQtyFor($item) }})
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @include('stock-requisition.partials.signature-table', ['signers' => $dnSigners])
        @include('stock-requisition.partials.approval-notes')
    </div>
</div>

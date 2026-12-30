{{--
    ตารางอุปกรณ์ในใบเสนอราคา
    $showPrices       แสดงราคาขาย
    $showInternalCost แสดงต้นทุนภายใน ต้องเป็น false เสมอบนเอกสารที่ลูกค้าเห็น
--}}
@php
    $showInternalCost = $showInternalCost ?? false;
    $equipmentRows = $quotation->resolved_equipment_items;
    // รายการที่ไม่มีราคาเลย ไม่ต้องแสดงคอลัมน์ราคาเป็นศูนย์ทั้งหมด
    $showPrices = ($showPrices ?? true) && ($showInternalCost || $quotation->equipment_total_selling > 0);
    $leadColumns = 5;
    $typeLabels = \App\Models\QuotationEquipmentItem::typeLabels();
@endphp
@if ($equipmentRows->isNotEmpty())
<div class="quotation-equipment-wrap">
    <div class="table-responsive">
    <table class="{{ $tableClass ?? 'table-bordered mb-0 quotation-table quotation-equipment-table' }}">
        <colgroup>
            <col class="quotation-eq-no"><col class="quotation-eq-name"><col class="quotation-eq-type"><col class="quotation-eq-qty"><col class="quotation-eq-unit">
            @if ($showPrices)
                <col class="quotation-eq-money"><col class="quotation-eq-money">
            @endif
            @if ($showInternalCost)
                <col class="quotation-eq-money d-print-none"><col class="quotation-eq-money d-print-none">
            @endif
            <col class="quotation-eq-remark">
        </colgroup>
        <thead>
            @if ($showBanner ?? true)
            <tr class="quotation-table-banner-row">
                <th colspan="{{ 6 + ($showPrices ? 2 : 0) + ($showInternalCost ? 2 : 0) }}">{{ __('รายการอุปกรณ์ที่เกี่ยวข้อง') }}</th>
            </tr>
            @endif
            <tr>
                <th class="quotation-eq-no">{{ __('ลำดับ') }}</th>
                <th class="quotation-eq-name">{{ __('รายการอุปกรณ์') }}</th>
                <th class="quotation-eq-type">{{ __('ประเภท') }}</th>
                <th class="quotation-eq-qty">{{ __('จำนวน') }}</th>
                <th class="quotation-eq-unit">{{ __('หน่วย') }}</th>
                @if ($showPrices)
                    <th class="quotation-eq-money">{{ __('ราคาต่อหน่วย (บาท)') }}</th>
                    <th class="quotation-eq-money">{{ __('ราคารวม (บาท)') }}</th>
                @endif
                @if ($showInternalCost)
                    <th class="quotation-eq-money d-print-none">{{ __('ต้นทุนต่อหน่วย (ภายใน)') }}</th>
                    <th class="quotation-eq-money d-print-none">{{ __('ต้นทุนรวม (ภายใน)') }}</th>
                @endif
                <th class="quotation-eq-remark">{{ __('หมายเหตุ') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($equipmentRows as $equipment)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>{{ $equipment->item_name }}</td>
                    <td>{{ $typeLabels[$equipment->equipment_type] ?? $equipment->equipment_type }}</td>
                    @if ($equipment->hasNumericQuantity())
                        <td class="text-center">{{ number_format($equipment->quantity) }}</td>
                        <td class="text-center">{{ $equipment->unit }}</td>
                    @else
                        <td colspan="2" class="text-center">{{ $equipment->unit }}</td>
                    @endif
                    @if ($showPrices)
                        <td class="text-end">{{ (float) $equipment->unit_price > 0 ? number_format((float) $equipment->unit_price, 2) : '-' }}</td>
                        <td class="text-end">{{ (float) $equipment->total_price > 0 ? number_format((float) $equipment->total_price, 2) : '-' }}</td>
                    @endif
                    @if ($showInternalCost)
                        <td class="text-end d-print-none">{{ (float) $equipment->cost_unit_price > 0 ? number_format((float) $equipment->cost_unit_price, 2) : '-' }}</td>
                        <td class="text-end d-print-none">{{ (float) $equipment->cost_total_price > 0 ? number_format((float) $equipment->cost_total_price, 2) : '-' }}</td>
                    @endif
                    <td>{{ $equipment->remarks }}</td>
                </tr>
            @endforeach
            @if ($showPrices)
                <tr class="quotation-summary-row">
                    <td colspan="{{ $leadColumns + 1 }}" class="text-end fw-bold">{{ __('รวมมูลค่าอุปกรณ์ทั้งหมด') }}</td>
                    <td class="text-end fw-bold">{{ number_format($quotation->equipment_total_selling, 2) }}</td>
                    @if ($showInternalCost)
                        <td class="d-print-none"></td>
                        <td class="text-end fw-bold d-print-none">{{ number_format($quotation->equipment_total_cost, 2) }}</td>
                    @endif
                    <td></td>
                </tr>
            @endif
        </tbody>
    </table>
    </div>
</div>
@endif

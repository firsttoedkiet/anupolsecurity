@php
    $sigSrc = $sigSrc ?? function (?string $path): ?string {
        if ($path === null || $path === '') {
            return null;
        }
        if (! \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return null;
        }

        return asset('storage/' . ltrim($path, '/'));
    };
@endphp

@if (empty($layoutEditorMode))
    @include('partials.document-layout-styles', [
        'templateKey' => 'stock-requisition',
        'layoutOverride' => $layoutOverride ?? null,
        'forceLayoutPreview' => $forceLayoutPreview ?? false,
    ])
@endif

<div class="sr-doc doc-layout-root-stock_requisition">
    <div class="doc-layout-block" data-block="title">
        <h3 class="sr-title mb-0">{{ __('แบบฟอร์มใบเบิกเครื่องแบบและอุปกรณ์รักษาความปลอดภัย') }}</h3>
    </div>

    <div class="doc-layout-block" data-block="body">
        <div class="sr-row">
            <span class="sr-label">{{ __('ชื่อผู้เบิก') }}</span>
            <span class="sr-value flex-grow">{{ $req->requester_name ?? $req->requester?->name }}</span>
            <span class="sr-label">{{ __('ตำแหน่ง') }}</span>
            <span class="sr-value w-md">{{ $req->requester_position ?? '-' }}</span>
            <span class="sr-label">{{ __('สังกัด') }}</span>
            <span class="sr-value flex-grow">{{ $req->requester_affiliation ?? '-' }}</span>
        </div>
        <div class="sr-row">
            <span class="sr-label">{{ __('วันเบิก') }}</span>
            <span class="sr-value w-sm">{{ ($req->requisition_date ?? $req->created_at)->format('d/m/Y') }}</span>
            <span class="sr-label">{{ __('เลขที่') }}</span>
            <span class="sr-value w-md">{{ $req->requisition_no }}</span>
        </div>
        <div class="sr-row">
            <span class="sr-label">{{ __('วัตถุประสงค์การใช้งาน') }}</span>
            <span class="sr-value flex-grow">
                {{ __(\App\Models\StockRequisition::$purposes[$req->purpose] ?? $req->purpose) }}
                @if ($req->purpose === 'other')
                    ({{ $req->purpose_other }})
                @endif
            </span>
        </div>
        <div class="sr-row">
            <span class="sr-label">{{ __('คลังที่เบิก') }}</span>
            <span class="sr-value flex-grow">{{ $req->warehouse?->name ?? '-' }}</span>
        </div>
    </div>

    <div class="doc-layout-block" data-block="footer">
        <table class="sr-items-table">
            <thead>
                <tr>
                    <th>{{ __('ลำดับ') }}</th>
                    <th>{{ __('รหัสวัสดุ') }}</th>
                    <th>{{ __('รายการ') }}</th>
                    <th>{{ __('จำนวน') }}</th>
                    <th>{{ __('หน่วย') }}</th>
                    <th>{{ __('ราคาขาย') }}</th>
                    <th>{{ __('รวมเงิน') }}</th>
                    <th>{{ __('หมายเหตุ') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($req->items as $idx => $i)
                    <tr>
                        <td class="sr-text-center">{{ $idx + 1 }}</td>
                        <td>{{ $i->stockItem?->equipment_code }}</td>
                        <td>{{ $i->stockItem?->name }} @if ($i->stockItem?->size)({{ $i->stockItem->size }})@endif</td>
                        <td class="sr-text-center">{{ number_format($i->quantity) }}</td>
                        <td class="sr-text-center">{{ $i->unit ?? __('ชิ้น') }}</td>
                        <td class="sr-text-center">{{ number_format($i->unit_price, 2) }}</td>
                        <td class="sr-text-center">{{ number_format($i->quantity * $i->unit_price, 2) }}</td>
                        <td>{{ $i->remark ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="6">{{ __('รวมทั้งสิ้น') }}</th>
                    <th class="sr-text-center">{{ number_format($req->total_amount, 2) }}</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>

        <table class="sr-signature-table">
            <thead>
                <tr>
                    <th>{{ __('ผู้ขอเบิก') }}</th>
                    <th>{{ __('ผู้อนุมัติเบิก') }}</th>
                    <th>{{ __('ผู้อนุมัติจ่าย') }}</th>
                    <th>{{ __('ผู้รับพัสดุ') }}</th>
                    <th>{{ __('ผู้ลงบันทึก') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    @foreach (['requester_signature', 'approver_issue_signature', 'approver_disburse_signature', 'material_receiver_signature', 'recorder_signature'] as $sigField)
                        <td class="sr-signature-cell">
                            @if ($src = $sigSrc($req->{$sigField} ?? null))
                                <img src="{{ $src }}" alt="" style="max-height:48px;max-width:100%;">
                            @endif
                        </td>
                    @endforeach
                </tr>
                <tr>
                    <td class="sr-name-cell">{{ $req->requester_name ?? $req->requester?->name ?? '' }}</td>
                    <td class="sr-name-cell">&nbsp;</td>
                    <td class="sr-name-cell">&nbsp;</td>
                    <td class="sr-name-cell">&nbsp;</td>
                    <td class="sr-name-cell">&nbsp;</td>
                </tr>
                <tr>
                    @for ($c = 0; $c < 5; $c++)
                        <td class="sr-date-cell">{{ __('วันที่') }}....................</td>
                    @endfor
                </tr>
            </tbody>
        </table>
    </div>
</div>

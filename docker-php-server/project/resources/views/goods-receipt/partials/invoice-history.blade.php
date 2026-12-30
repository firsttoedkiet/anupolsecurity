<div class="wh-3way-card mt-3">
    <div class="wh-3way-header">
        <h5 class="wh-3way-title"><i class="ti ti-history text-primary"></i> {{ __('ประวัติการตรวจและส่งกลับใบวางบิล') }}</h5>
    </div>
    <div class="wh-3way-body">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('วันเวลา') }}</th>
                        <th>{{ __('รอบที่') }}</th>
                        <th>{{ __('เหตุการณ์') }}</th>
                        <th>{{ __('ผู้ดำเนินการ') }}</th>
                        <th>{{ __('ใบแจ้งหนี้') }}</th>
                        <th>{{ __('สาเหตุ / หมายเหตุ') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($gr->invoiceRevisions as $revision)
                        <tr>
                            <td class="wh-num text-nowrap">{{ btDate($revision->acted_at, 'd/m/Y H:i') }}</td>
                            <td class="wh-num">{{ $revision->revision_no }}</td>
                            <td>{{ __(\App\Models\GoodsReceiptInvoiceRevision::$actions[$revision->action] ?? $revision->action) }}</td>
                            <td>{{ $revision->actor?->name ?? '-' }}</td>
                            <td>
                                <div>{{ $revision->invoice_no ?? '-' }}</div>
                                @if ($revision->invoice_amount !== null)
                                    <div class="small text-muted wh-num">{{ priceFormat($revision->invoice_amount) }}</div>
                                @endif
                                @if ($url = $revision->attachmentUrl())
                                    <a href="{{ $url }}" target="_blank" rel="noopener" class="small">{{ __('ดูไฟล์ใบแจ้งหนี้') }}</a>
                                @endif
                            </td>
                            <td>
                                @if ($label = \App\Models\GoodsReceiptInvoiceRevision::discrepancyLabel($revision->discrepancy_type, $revision->missing_documents))
                                    <div class="fw-semibold">{{ $label }}</div>
                                @endif
                                <div style="white-space: pre-line;">{{ $revision->reason ?: ($label ? '' : '-') }}</div>
                                @if ($revision->vendor_response_due_at)
                                    <div class="small text-muted">{{ __('วันนัดรับเอกสารแก้ไข') }} {{ btDate($revision->vendor_response_due_at) }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

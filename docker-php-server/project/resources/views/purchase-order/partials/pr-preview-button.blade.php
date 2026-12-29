{{-- ปุ่มเปิดใบขอซื้อในหน้าต่างเดิม ใช้คู่กับ pr-preview-modal --}}
<button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" data-bs-toggle="modal" data-bs-target="#prPreviewModal"
    data-preview-url="{{ route('purchase-request.print', ['id' => encrypt($previewPr->id), 'embed' => 1]) }}"
    data-preview-title="{{ $previewPr->reference_no ?? $previewPr->document_no }}">
    <i class="ti ti-eye me-1"></i>{{ __('ดูรายละเอียดใบขอซื้อ') }}
</button>

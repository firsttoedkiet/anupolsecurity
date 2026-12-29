@if ($req->warehouse_check_note)
    <div class="sr-row"><span class="sr-label">{{ __('หมายเหตุการตรวจ (เจ้าหน้าที่คลัง)') }}</span><span class="sr-value flex-grow">{{ $req->warehouse_check_note }}</span></div>
@endif
@if ($req->head_approval_note)
    <div class="sr-row"><span class="sr-label">{{ __('เหตุผลการอนุมัติ (หัวหน้าคลัง)') }}</span><span class="sr-value flex-grow">{{ $req->head_approval_note }}</span></div>
@endif
@if ($req->executive_approval_note)
    <div class="sr-row"><span class="sr-label">{{ __('เหตุผลการอนุมัติ (ผู้บริหาร)') }}</span><span class="sr-value flex-grow">{{ $req->executive_approval_note }}</span></div>
@endif
@if ($req->head_approved_by && !$req->head_signature && $req->signed_attachment)
    <div class="sr-row"><span class="sr-label">{{ __('หมายเหตุ') }}</span><span class="sr-value flex-grow">{{ __('หัวหน้าคลังอนุมัติโดยแนบเอกสารที่เซ็นแล้ว') }}</span></div>
@endif

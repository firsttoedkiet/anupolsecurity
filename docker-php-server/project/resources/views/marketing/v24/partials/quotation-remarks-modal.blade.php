{{-- ข้อ #17: แก้หมายเหตุเฉพาะลูกค้ารายนี้ --}}
@php $remarksReason = $appStatus === 'approved'; @endphp
<div class="modal fade" id="qtRemarksModal" tabindex="-1" aria-labelledby="qtRemarksModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" action="{{ route('marketing.workflow.quotation.remarks', $quotation->id) }}" class="modal-content">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="qtRemarksModalLabel">{{ __('แก้ไขหมายเหตุในใบเสนอราคา') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <label class="form-label fw-bold" for="qt_remarks_notes">{{ __('หมายเหตุ') }}</label>
                <textarea class="form-control mb-4" id="qt_remarks_notes" name="notes" rows="3" maxlength="3000">{{ old('notes', $quotation->notes) }}</textarea>
                @include('quotation.partials.footer-notes-fields', ['quotation' => $quotation])
                @if ($remarksReason)
                    <div class="border-top pt-3">
                        <label class="form-label fw-bold" for="qt_edit_reason">{{ __('เหตุผลการแก้ไข') }} <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="qt_edit_reason" name="edit_reason" rows="2" maxlength="1000" required>{{ old('edit_reason') }}</textarea>
                        @unless ($linkedContract)
                            <div class="form-check mt-3">
                                <input class="form-check-input" type="checkbox" id="qt_material" name="affects_material_terms" value="1" @checked(old('affects_material_terms'))>
                                <label class="form-check-label" for="qt_material">{{ __('การแก้ไขนี้กระทบเงื่อนไขราคาหรือความรับผิดตามสัญญา ให้เข้าสู่กระบวนการอนุมัติใหม่') }}</label>
                            </div>
                        @endunless
                        <p class="small text-muted mt-2 mb-0">{{ __('ระบบเก็บใบเสนอราคาฉบับที่อนุมัติเดิมไว้ในประวัติเอกสาร') }}</p>
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">{{ __('ยกเลิก') }}</button>
                <button type="submit" class="btn btn-primary btn-sm">{{ __('บันทึกหมายเหตุ') }}</button>
            </div>
        </form>
    </div>
</div>

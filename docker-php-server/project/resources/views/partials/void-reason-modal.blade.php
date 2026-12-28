{{--
    Shared reason modal for void / restore actions (TOR SYS-03).
    Forms with class "js-void-form" (or whose action contains "/void") are
    intercepted by the script in admin/footer.blade.php.
--}}
<div class="modal fade" id="voidReasonModal" tabindex="-1" aria-labelledby="voidReasonModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="voidReasonModalLabel">{{ __('ระบุเหตุผลการยกเลิก / กู้คืน') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <label for="voidReasonInput" class="form-label">
                    {{ __('เหตุผล') }} <span class="text-danger">*</span>
                </label>
                <textarea id="voidReasonInput" class="form-control" rows="3" maxlength="1000"
                    placeholder="{{ __('กรุณาระบุเหตุผลการยกเลิก') }}" required></textarea>
                <div class="invalid-feedback" id="voidReasonError">{{ __('กรุณาระบุเหตุผลการยกเลิก') }}</div>
                <small class="form-text text-muted">{{ __('เหตุผลจะถูกบันทึกไว้ในประวัติการยกเลิกและไม่สามารถแก้ไขได้') }}</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('ยกเลิก') }}</button>
                <button type="button" class="btn btn-danger" id="voidReasonConfirm">{{ __('ยืนยัน') }}</button>
            </div>
        </div>
    </div>
</div>

@unless (app(\App\Services\Marketing\ApproverSignatureService::class)->hasSignature(auth()->user()))
    <div class="alert alert-warning py-2 small mb-1">
        {{ __('คุณยังไม่ได้บันทึกลายเซ็น อนุมัติได้ แต่เอกสารจะไม่มีลายเซ็นของคุณ') }}
        <a href="{{ route('profile.signature.edit') }}" class="fw-semibold">{{ __('บันทึกลายเซ็น') }}</a>
    </div>
@endunless

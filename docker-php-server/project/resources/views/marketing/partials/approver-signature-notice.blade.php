@unless (app(\App\Services\Marketing\ApproverSignatureService::class)->hasSignature(auth()->user()))
    <div class="alert alert-info py-2 small mb-1">
        {{ __('คุณยังไม่ได้ตั้งลายเซ็น เอกสารจะแสดงชื่อของคุณแทน') }}
        <a href="{{ route('profile.signature.edit') }}" class="fw-semibold">{{ __('บันทึกลายเซ็น') }}</a>
    </div>
@endunless

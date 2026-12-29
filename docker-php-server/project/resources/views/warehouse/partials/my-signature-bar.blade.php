{{-- ลายเซ็นโปรไฟล์ที่จะลงให้เมื่อกดอนุมัติ --}}
@php $mySignature = app(\App\Services\Marketing\ApproverSignatureService::class)->previewDataUrl(Auth::user()); @endphp
<div class="alert alert-light border d-flex flex-wrap align-items-center gap-3 py-2 mb-3" id="my-signature-bar">
    @if ($mySignature)
        <img src="{{ $mySignature }}" alt="{{ __('ลายเซ็นของฉัน') }}" class="border rounded bg-white" style="max-height: 44px;">
        <span class="small">{{ __('เมื่อกดอนุมัติ ระบบจะใช้ลายเซ็นจากโปรไฟล์ของคุณ') }}</span>
    @else
        <span class="small">{{ __('คุณยังไม่ได้ตั้งลายเซ็น เอกสารจะแสดงชื่อของคุณแทน') }}</span>
        <a href="{{ route('profile.signature.edit') }}" target="_blank" rel="noopener" class="small">{{ __('ตั้งลายเซ็นของฉัน') }}</a>
    @endif
</div>

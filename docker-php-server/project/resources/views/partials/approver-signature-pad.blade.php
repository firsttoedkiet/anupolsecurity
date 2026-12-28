{{-- ช่องลายเซ็นผู้อนุมัติ: เจ้าของแก้ได้ คนอื่นเห็นอย่างเดียว --}}
@php
    $canChangeSignature = app(\App\Services\Marketing\ApproverSignatureService::class)
        ->canChange(auth()->user(), $documentClass, $document, $roleKey);
@endphp
@if ($canChangeSignature)
    @include('partials.signature-pad-inline', ['roleKey' => $roleKey, 'existingPath' => $existingPath])
@else
    <div class="border rounded bg-light p-2 mt-2 small text-muted">
        @if ($existingPath)
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($existingPath) }}" alt="" class="img-fluid bg-white border rounded d-block mb-1" style="max-height: 72px;">
            {{ __('ลายเซ็นของผู้อนุมัติ แก้ไขได้เฉพาะเจ้าของ') }}
        @else
            {{ __('ระบบจะใส่ลายเซ็นให้เมื่อผู้มีอำนาจอนุมัติเอกสาร') }}
        @endif
    </div>
@endif

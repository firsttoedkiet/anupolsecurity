{{-- รูปลายเซ็นฝังใน PDF จากพาธบน disk public ไม่แสดงอะไรเมื่อไม่มีไฟล์ --}}
@if (!empty($path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($path))
    <img src="data:image/png;base64,{{ base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($path)) }}" class="signature" alt="">
@endif

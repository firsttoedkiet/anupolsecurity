@php
    // TOR SYS-18: help ต่อหน้า — แสดงเฉพาะ route ที่ HelpRegistry ตั้งไว้ (ย่อได้, ไม่บดบังเนื้อหา)
    // ฟอร์มที่เปิดในหน้าต่างซ้อนต้องส่ง helpId ของตัวเอง ไม่ให้ซ้ำกับแถบของหน้าที่อยู่ด้านหลัง
    $helpEntry = \App\Support\HelpRegistry::forCurrent();
    $helpId = $helpId ?? 'contextual-help-body';
@endphp
@if($helpEntry)
    <div class="card mb-3 d-print-none" style="border-left:4px solid #17a2b8;">
        <div class="card-body py-2 px-3">
            <button class="btn btn-sm px-0 py-2 border-0 text-start d-flex align-items-center gap-2 text-info fw-semibold" type="button"
                style="min-height:40px;"
                data-bs-toggle="collapse" data-bs-target="#{{ $helpId }}" aria-expanded="false" aria-controls="{{ $helpId }}">
                <i class="ti ti-help-circle"></i> {{ __('วิธีใช้หน้านี้:') }} {{ __($helpEntry['title']) }}
                <i class="ti ti-chevron-down f-14"></i>
            </button>
            <div class="collapse" id="{{ $helpId }}">
                <ol class="mb-2 mt-2 ps-4 small">
                    @foreach($helpEntry['steps'] as $step)
                        <li class="mb-1">{{ __($step) }}</li>
                    @endforeach
                </ol>
                @if(!empty($helpEntry['links']))
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($helpEntry['links'] as $lnk)
                            <a href="{{ $lnk['url'] }}" class="btn btn-sm btn-outline-info">{{ $lnk['label'] }}</a>
                        @endforeach
                    </div>
                @endif
                @if(\Illuminate\Support\Facades\Route::has('FAQ.index') && \Illuminate\Support\Facades\Gate::check('manage FAQ'))
                    <div class="small text-muted mt-2">{{ __('ต้องการเรื่องอื่น?') }}
                        <a href="{{ route('FAQ.index') }}">{{ __('คำถามที่พบบ่อย') }}</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif

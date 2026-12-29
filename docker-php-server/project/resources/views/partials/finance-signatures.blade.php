{{-- ลายเซ็นของใบแจ้งหนี้ ใบเสร็จ และใบลดหนี้: ใช้ $document และ $signRoute --}}
@if (Auth::user()->type !== 'client')
    @php
        $signatureSlots = app(\App\Services\FinanceDocumentSignatureService::class)->slots($document, Auth::user());
        $canSignAny = in_array(true, array_column($signatureSlots, 'can_sign'), true);
    @endphp
    <div class="card mt-4 d-print-none no-print" id="signatures">
        <div class="card-header">
            <h5 class="mb-0">{{ __('ลายเซ็นในเอกสาร') }}</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route($signRoute, encrypt($document->id)) }}">
                @csrf
                <div class="row">
                    @foreach ($signatureSlots as $role => $slot)
                        <div class="col-md-6 mb-3">
                            <div class="fw-semibold">
                                {{ $loop->iteration }}. {{ __($slot['label']) }}
                                @if ($slot['is_ceo_slot'])
                                    <span class="text-muted small">({{ __('CEO เซ็น ก่อนอนุมัติ') }})</span>
                                @endif
                            </div>
                            @if ($slot['signer'])
                                <div class="text-muted small">{{ __('ลงลายเซ็นโดย') }} {{ $slot['signer'] }} {{ btDate($slot['signed_at'], 'd/m/Y H:i') }}</div>
                            @endif
                            @if ($slot['can_sign'])
                                @include('partials.signature-pad-inline', ['roleKey' => $role, 'existingPath' => $slot['path']])
                            @elseif ($slot['path'])
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($slot['path']) }}" alt="" class="img-fluid border rounded bg-white mt-1" style="max-height: 72px;">
                            @else
                                <div class="text-muted small mt-1">{{ __('ยังไม่มีลายเซ็น') }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
                @if ($canSignAny)
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('บันทึกลายเซ็น') }}</button>
                @endif
            </form>
        </div>
    </div>
@endif

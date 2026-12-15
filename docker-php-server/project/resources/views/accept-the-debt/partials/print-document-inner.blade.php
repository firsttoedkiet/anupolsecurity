@php
    $pdfMode = $pdfMode ?? false;
    $sigSrc = function (?string $path) use ($pdfMode) {
        if ($path === null || $path === '') {
            return null;
        }
        if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return null;
        }
        if ($pdfMode) {
            return 'data:image/png;base64,' . base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($path));
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
    };
@endphp
<p class="mb-2"><strong>{{ __('เรื่อง') }}</strong> {{ __('ยินยอมรับสภาพหนี้') }}</p>
<p class="mb-3"><strong>{{ __('เรียน') }}</strong> {{ __('กรรมการผู้จัดการ บริษัท') }}</p>

<div class="mb-4" style="line-height: 1.8;">
    <div class="d-flex align-items-end mb-2">
        <div style="width: 50px;"></div>
        <div>{{ __('กระผม/ดิฉัน') }}&nbsp;</div>
        <div class="flex-grow-1 text-center" style="border-bottom: 1px dotted #000;">
            {{ $record->debtor_name ?? '' }}
        </div>
        <div>&nbsp;{{ __('รหัส') }}&nbsp;</div>
        <div class="text-center" style="border-bottom: 1px dotted #000; width: 120px;">
            {{ $record->employee_code ?? '' }}
        </div>
        <div>&nbsp;{{ __('วันเริ่มงาน') }}&nbsp;</div>
        <div class="text-center" style="border-bottom: 1px dotted #000; width: 140px;">
            {{ $record->start_date ? $record->start_date->format('d/m/Y') : '' }}
        </div>
    </div>
    <div class="d-flex align-items-end mb-2">
        <div>{{ __('ประจำหน่วยงาน') }}&nbsp;</div>
        <div class="flex-grow-1 text-center" style="border-bottom: 1px dotted #000;">
            {{ $record->department ?? '' }}
        </div>
        <div>&nbsp;{{ __('บริษัท') }}&nbsp;</div>
        <div class="text-center" style="border-bottom: 1px dotted #000; width: 250px;">
            {{ $record->company_name ?? '' }}
        </div>
    </div>
    <div class="d-flex align-items-end mb-2">
        <div>{{ __('ยินยอมรับสภาพหนี้ความเสียหายที่เกิดขึ้น เรื่อง') }}&nbsp;</div>
        <div class="flex-grow-1 text-center" style="border-bottom: 1px dotted #000;">
            {{ $record->description ?? '' }}
        </div>
    </div>
    <div class="d-flex align-items-end mb-2">
        <div class="flex-grow-1 text-center" style="border-bottom: 1px dotted #000;">
            &nbsp;
        </div>
    </div>
    <div class="d-flex align-items-end mb-2">
        <div>{{ __('เหตุเกิดเมื่อวันที่') }}&nbsp;</div>
        <div class="flex-grow-1 text-center" style="border-bottom: 1px dotted #000;">
            {{ $record->incident_date ? $record->incident_date->format('d/m/Y') : '' }}
        </div>
        <div>&nbsp;{{ __('ค่าเสียหายที่ต้องรับผิดชอบเป็นเงิน') }}&nbsp;</div>
        <div class="text-center" style="border-bottom: 1px dotted #000; width: 150px;">
            {{ $record->amount ? number_format($record->amount, 2) : '' }}
        </div>
        <div>&nbsp;{{ __('บาท') }}</div>
    </div>
    <div class="d-flex align-items-end mb-3">
        <div>(</div>
        <div class="text-center" style="border-bottom: 1px dotted #000; min-width: 250px; padding: 0 10px;">
            {{ $record->amount ? bahtText($record->amount) : '' }}
        </div>
        <div>)</div>
    </div>
</div>

<p class="mb-3">{{ __('หลังจากการสอบสวนแล้ว ข้าพเจ้ายินยอมให้หักเงินค่าแรงเป็นงวดๆ ดังนี้') }}</p>

<table class="report-table mb-3">
    <thead>
        <tr>
            <th class="text-center" style="width: 50px;">{{ __('ลำดับ') }}</th>
            <th class="text-center">{{ __('ค่าแรงงวดวันที่') }}</th>
            <th class="text-center">{{ __('จำนวนเงิน') }} (บาท)</th>
        </tr>
    </thead>
    <tbody>
        @if ($record->installments && $record->installments->isNotEmpty())
            @foreach ($record->installments as $idx => $item)
            <tr>
                <td class="text-center">{{ $idx + 1 }}</td>
                <td class="text-center">{{ $item->installment_date?->format('d/m/Y') ?? '-' }}</td>
                <td class="text-end">{{ number_format($item->amount ?? 0, 2) }}</td>
            </tr>
            @endforeach
            @if ($record->installments->count() < 5)
                @for ($i = 0; $i < (5 - $record->installments->count()); $i++)
                <tr>
                    <td class="text-center" style="height: 28px;">{{ $record->installments->count() + $i + 1 }}</td>
                    <td style="height: 28px;"></td>
                    <td></td>
                </tr>
                @endfor
            @endif
        @else
            @for ($i = 0; $i < 5; $i++)
            <tr>
                <td class="text-center" style="height: 28px;">{{ $i + 1 }}</td>
                <td style="height: 28px;"></td>
                <td></td>
            </tr>
            @endfor
        @endif
    </tbody>
</table>

<p class="mb-4">{{ __('จึงเรียนมาเพื่อทราบและขอความอนุเคราะห์ผ่อนหักเงินค่าแรงดังกล่าว') }}</p>

<div style="max-width: 480px; margin-left: auto;">
    <p class="mb-4">{{ __('ขอแสดงความนับถือ') }}</p>
    <table style="border-collapse: collapse; font-size: 14px; width: 100%;">
        <colgroup>
            <col style="width: 45px;">
            <col style="width: 250px;">
            <col style="width: auto;">
        </colgroup>
        <tbody>
            <tr>
                <td style="vertical-align: bottom; padding: 0 4px 0 0;">{{ __('ลงชื่อ') }}</td>
                <td style="vertical-align: bottom; padding: 0 4px; text-align: center;">
                    @if ($s1 = $sigSrc($record->debtor_signature))
                        <img src="{{ $s1 }}" alt="" class="atd-sig-img" style="max-height: 64px; max-width: 220px;"/>
                    @else
                        ..............................................................
                    @endif
                </td>
                <td style="vertical-align: bottom; white-space: nowrap; padding: 0 0 0 4px;">{{ __('ผู้ให้ความยินยอม') }}</td>
            </tr>
            <tr>
                <td></td>
                <td style="padding: 4px 4px 20px; text-align: center;">({{ $record->debtor_name ?: '..............................................................' }})</td>
                <td></td>
            </tr>
            <tr>
                <td style="vertical-align: bottom; padding: 0 4px 0 0;">{{ __('ลงชื่อ') }}</td>
                <td style="vertical-align: bottom; padding: 0 4px; text-align: center;">
                    @if ($s2 = $sigSrc($record->witness_writer_signature))
                        <img src="{{ $s2 }}" alt="" class="atd-sig-img" style="max-height: 64px; max-width: 220px;"/>
                    @else
                        ..............................................................
                    @endif
                </td>
                <td style="vertical-align: bottom; white-space: nowrap; padding: 0 0 0 4px;">{{ __('พยาน/ผู้เขียน') }}</td>
            </tr>
            <tr>
                <td></td>
                <td style="padding: 4px 4px 20px; text-align: center;">(..............................................................)</td>
                <td></td>
            </tr>
            <tr>
                <td style="vertical-align: bottom; padding: 0 4px 0 0;">{{ __('ลงชื่อ') }}</td>
                <td style="vertical-align: bottom; padding: 0 4px; text-align: center;">
                    @if ($s3 = $sigSrc($record->witness_signature))
                        <img src="{{ $s3 }}" alt="" class="atd-sig-img" style="max-height: 64px; max-width: 220px;"/>
                    @else
                        ..............................................................
                    @endif
                </td>
                <td style="vertical-align: bottom; white-space: nowrap; padding: 0 0 0 4px;">{{ __('พยาน') }}</td>
            </tr>
            <tr>
                <td></td>
                <td style="padding: 4px 4px 0; text-align: center;">(..............................................................)</td>
                <td></td>
            </tr>
        </tbody>
    </table>
</div>

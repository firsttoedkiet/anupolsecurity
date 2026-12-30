@php
    $pdfMode = $pdfMode ?? false;
@endphp
<p class="mb-2"><strong>{{ __('เรื่อง') }}</strong> {{ __('ยินยอมรับสภาพหนี้') }}</p>
<p class="mb-3"><strong>{{ __('เรียน') }}</strong> {{ __('กรรมการผู้จัดการ บริษัท') }}</p>

<div class="mb-4" style="line-height: 1.38;">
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
            {{ $record->start_date ? btDate($record->start_date, 'd/m/Y') : '' }}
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
            {{ $record->incident_date ? btDate($record->incident_date, 'd/m/Y') : '' }}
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
                <td class="text-center">{{ btDate($item->installment_date, 'd/m/Y') ?? '-' }}</td>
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

<p class="mb-2 text-end" style="padding-right: 60px;">{{ __('ขอแสดงความนับถือ') }}</p>
@include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper(__('ผู้ให้ความยินยอม'), $record->debtor_signature, $record->debtor_name, forPdf: $pdfMode),
        \App\Support\DocumentSignatureSlot::paper(__('พยาน/ผู้เขียน'), $record->witness_writer_signature, null, forPdf: $pdfMode),
        \App\Support\DocumentSignatureSlot::paper(__('พยาน'), $record->witness_signature, null, forPdf: $pdfMode),
    ],
    'variant' => 'clean',
])

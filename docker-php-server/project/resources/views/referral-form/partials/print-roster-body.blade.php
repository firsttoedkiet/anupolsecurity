@php
    /** @var \App\Models\ReferralForm $form */
    $emps = $form->employees;
    $minRows = 12;
    $pad = max(0, $minRows - $emps->count());
    $orgTitle = trim((string) ($form->recipientClient?->name ?? $form->recipient_line ?? $form->roster_org_title ?? ''));
@endphp
<div class="rf-print-root rf-a4 rf-roster-sheet">
    @include('partials.print-company-letterhead-settings', ['hideLetterheadBorder' => true, 'letterheadRightText' => 'FM-HR01-03'])
    
    <h1 class="rf-roster-title">{{ __('บัญชีรายชื่อพนักงานรักษาความปลอดภัย') }}</h1>
    <p class="rf-roster-sub">
        @if ($orgTitle !== '')
            {{ __('หน่วยงาน') }} {{ $orgTitle }}
        @else
            {{ __('หน่วยงาน') }} ——
        @endif
    </p>

    <table class="rf-table rf-roster-table" cellspacing="0" cellpadding="0">
        <thead>
            <tr>
                <th class="c-no">{{ __('ลำดับ') }}</th>
                <th class="c-name">{{ __('ชื่อ-นามสกุล') }}</th>
                <th class="c-pos">{{ __('ตำแหน่ง') }}</th>
                <th class="c-rm">{{ __('หมายเหตุ') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($emps as $emp)
                @php
                    $posCell = trim((string) ($emp->position ?? ''));
                    $rmCell = trim((string) ($emp->remark ?? ''));
                @endphp
                <tr>
                    <td class="c-no">{{ $loop->iteration }}</td>
                    <td class="c-name">{{ $emp->full_name }}</td>
                    <td class="c-pos">@if ($posCell === '')&nbsp;@else{{ $posCell }}@endif</td>
                    <td class="c-rm">@if ($rmCell === '')&nbsp;@else{{ $rmCell }}@endif</td>
                </tr>
            @endforeach
            @for ($i = 0; $i < $pad; $i++)
                <tr>
                    <td class="c-no">{{ $emps->count() + $i + 1 }}</td>
                    <td class="c-name">&nbsp;</td>
                    <td class="c-pos">&nbsp;</td>
                    <td class="c-rm">&nbsp;</td>
                </tr>
            @endfor
        </tbody>
    </table>

    <div style="margin: 2em auto 0 auto; text-align: center; width: 100%;">
        <p class="rf-strong" style="margin-bottom:0.8em;">{{ __('ตรวจถูกต้อง') }}</p>
        
        <table style="margin: 0 auto; border: none; width: auto;" cellpadding="0" cellspacing="0">
            <tr>
                <td style="vertical-align: bottom; padding-right: 10px; padding-bottom: 5px;">พ.อ.</td>
                <td style="vertical-align: bottom; text-align: center; height: 50px;">
                    <img src="{{ asset('assets/images/licens.jpg') }}" style="max-height: 50px; max-width: 140px; display: inline-block; mix-blend-mode: multiply;" alt="Signature">
                </td>
            </tr>
        </table>

        @if (trim((string) ($form->signatory_name ?? '')) !== '')
            <p class="rf-sig-name" style="margin-top: 0.2em;">( {{ $form->signatory_name }} )</p>
        @else
            <p class="rf-sig-name" style="margin-top: 0.2em;">( วิชัย รุ่งเรืองศรี )</p>
        @endif
        
        @if (trim((string) ($form->signatory_position ?? '')) !== '')
            <p class="rf-sig-pos">{{ $form->signatory_position }}</p>
        @else
            <p class="rf-sig-pos">ผู้จัดการฝ่ายทรัพยากรมนุษย์</p>
        @endif
    </div>
</div>

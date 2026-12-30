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

    @include('partials.standard-signature-block', ['variant' => 'clean', 'slots' => [
        ['src' => is_file(public_path('assets/images/licens.jpg')) ? asset('assets/images/licens.jpg') : null] + \App\Support\DocumentSignatureSlot::paper('ตรวจถูกต้อง', null, 'พ.อ. ' . (trim((string) $form->signatory_name) ?: 'วิชัย รุ่งเรืองศรี'), null, trim((string) $form->signatory_position) ?: 'ผู้จัดการฝ่ายทรัพยากรมนุษย์'),
    ]])
</div>

@php
    /** @var \App\Models\ReferralForm $form */
    $recipientDisplay = trim((string) ($form->recipientClient?->name ?? $form->recipient_line ?? ''));
    
    $attachments = [];
    if ($form->attachments->isNotEmpty()) {
        foreach ($form->attachments as $att) {
            $attachments[] = [
                'name' => $att->item_name,
                'qty'  => $att->quantity,
                'unit' => $att->unit
            ];
        }
    } else {
        $attRaw = trim((string) ($form->attachment_description ?? ''));
        $attTextLines = $attRaw !== '' ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $attRaw)))) : [];
        foreach($attTextLines as $line) {
             $attachments[] = [
                'name' => $line,
                'qty' => '',
                'unit' => ''
             ];
        }
    }
    
    $bodyRaw = trim((string) ($form->body_letter ?? ''));
    $paragraphs = [];
    if ($bodyRaw !== '') {
        $parts = preg_split('/\n\s*\n/', $bodyRaw);
        $parts = is_array($parts) ? $parts : [$bodyRaw];
        foreach ($parts as $part) {
            $part = trim((string) $part);
            if ($part !== '') {
                $paragraphs[] = $part;
            }
        }
        if ($paragraphs === []) {
            $paragraphs[] = $bodyRaw;
        }
    }
@endphp
<div class="rf-print-root rf-a4">
    @include('partials.print-company-letterhead-settings')
    <div style="margin-bottom: 1.2em;">
        <div style="float: left; width: 50%;">
            {{ __('เลขที่') }} {{ $form->document_no }}
        </div>
        <div style="float: left; width: 50%;">
            {{ __('วันที่') }} {{ $form->documentDateThaiLongFormatted() }}
        </div>
        <div style="clear: both;"></div>
    </div>

    <table style="width: 100%; margin-bottom: 0.35em; border: none;" cellpadding="0" cellspacing="0">
        <tr>
            <td style="width: 4.2em; vertical-align: top;">{{ __('เรื่อง') }}</td>
            <td style="vertical-align: top;">{{ $form->subject_line }}</td>
        </tr>
    </table>
    
    <table style="width: 100%; margin-bottom: 0.8em; border: none;" cellpadding="0" cellspacing="0">
        <tr>
            <td style="width: 4.2em; vertical-align: top;">{{ __('เรียน') }}</td>
            <td style="vertical-align: top;">{{ $recipientDisplay }}</td>
        </tr>
    </table>

    @if (count($attachments) > 0)
        <table style="width: 100%; margin: 1em 0 1.5em 0; border: none; padding: 0;" cellpadding="0" cellspacing="0">
            @foreach ($attachments as $index => $att)
                <tr>
                    <td style="vertical-align: top; width: 1%; white-space: nowrap; padding-right: 0.5em;">
                        @if($index === 0) {{ __('สิ่งที่ส่งมาด้วย') }} @endif
                    </td>
                    <td style="vertical-align: top; width: 3%; text-align: right; padding-right: 0.4em;">
                        {{ $index + 1 }}.
                    </td>
                    <td style="vertical-align: top; width: auto; padding-right: 1em;">
                        {{ $att['name'] }}
                    </td>
                    @if($att['qty'] !== '' || $att['unit'] !== '')
                    <td style="vertical-align: top; width: 8%; text-align: right; white-space: nowrap;">
                        {{ __('จำนวน') }}
                    </td>
                    <td style="vertical-align: top; width: 6%; text-align: center; white-space: nowrap;">
                        {{ $att['qty'] }}
                    </td>
                    <td style="vertical-align: top; width: 8%; text-align: left; white-space: nowrap;">
                        {{ $att['unit'] }}
                    </td>
                    @else
                    <td colspan="3"></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endif

    @if (count($paragraphs) > 0)
        <div class="rf-body">
            @foreach ($paragraphs as $para)
                <p>{!! nl2br(e($para)) !!}</p>
            @endforeach
        </div>
    @endif

    @if ($form->contacts->isNotEmpty())
        <div class="rf-contact-wrap" style="margin: 1.5em auto; text-align: center;">
            <p class="rf-contact-title" style="margin: 0 0 0.5em 0; text-align: center; font-weight: normal;">{{ __('ฝ่ายปฏิบัติการที่สามารถติดต่อได้ 24 ชม.') }}</p>
            <table style="margin: 0 auto; border: none; font-size: inherit; width: auto;" cellpadding="0" cellspacing="0">
                @foreach ($form->contacts as $index => $contact)
                    <tr>
                        <td style="padding: 0 1.5em 0.3em 0; text-align: left; white-space: nowrap;">
                            {{ $index + 1 }}. {{ $contact->contact_name }}
                        </td>
                        <td style="padding: 0 1em 0.3em 0; text-align: left; white-space: nowrap;">
                            {{ __('เบอร์โทรศัพท์') }}
                        </td>
                        <td style="padding: 0 0 0.3em 0; text-align: left; white-space: nowrap;">
                            {{ $contact->contact_phone }}
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <p class="rf-close">{{ __('จึงเรียนมาเพื่อโปรดทราบ') }}</p>

    <div class="rf-sig-wrap">
        <p class="rf-regards">{{ __('ขอแสดงความนับถือ') }}</p>

        <div style="margin: 1.5em 0 0.5em 0; text-align: center;">
            <table style="margin: 0 auto; border: none; width: auto;" cellpadding="0" cellspacing="0">
                <tr>
                    <td style="vertical-align: bottom; padding-right: 15px; padding-bottom: 5px;">พ.อ.</td>
                    <td style="vertical-align: bottom; text-align: center; height: 50px;">
                        <img src="{{ asset('assets/images/licens.jpg') }}" style="max-height: 50px; max-width: 140px; display: inline-block; mix-blend-mode: multiply;" alt="Signature">
                    </td>
                </tr>
            </table>
        </div>

        @if (trim((string) ($form->signatory_name ?? '')) !== '')
            <p class="rf-sig-name">( {{ $form->signatory_name }} )</p>
        @endif
        @if (trim((string) ($form->signatory_position ?? '')) !== '')
            <p class="rf-sig-pos">{{ $form->signatory_position }}</p>
        @endif
        <p class="rf-sig-co">{{ __('บริษัท รักษาความปลอดภัย อนุพล อินเตอร์กรุ๊ป จำกัด') }}</p>
    </div>
</div>

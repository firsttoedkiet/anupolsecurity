@php
    /** @var \App\Models\ReferralForm $form */
    $recipientDisplay = trim((string) ($form->recipientClient?->name ?? $form->recipient_line ?? ''));

    $subjectDisplay = __('ขออนุญาตนำพนักงานรักษาความปลอดภัยเข้าปฏิบัติงาน');

    $attachments = [];
    if ($form->attachments->isNotEmpty()) {
        foreach ($form->attachments as $att) {
            $attachments[] = [
                'name' => $att->item_name,
                'qty'  => $att->quantity,
                'unit' => $att->unit,
            ];
        }
    } else {
        $attRaw = trim((string) ($form->attachment_description ?? ''));
        $attTextLines = $attRaw !== '' ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $attRaw)))) : [];
        foreach ($attTextLines as $line) {
            $attachments[] = [
                'name' => $line,
                'qty' => '',
                'unit' => '',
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

    $employeesForList = $form->employees->filter(fn ($e) => trim((string) $e->full_name) !== '');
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
            <td style="vertical-align: top;">{{ $subjectDisplay }}</td>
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

    @if ($employeesForList->isNotEmpty())
        <div class="rf-perm-emp-block">
            <p class="rf-perm-emp-title">{{ __('รายชื่อพนักงานรักษาความปลอดภัยดังนี้') }}</p>
            @foreach ($employeesForList as $emp)
                <p class="rf-perm-emp-line">
                    - {{ $emp->full_name }}{{ trim((string) $emp->phone) !== '' ? ' ' . $emp->phone : '' }}
                </p>
            @endforeach
        </div>
    @endif

    @if ($form->contacts->isNotEmpty())
        <div class="rf-perm-contact-block">
            <p class="rf-perm-contact-title">{{ __('ฝ่ายปฏิบัติการที่สามารถติดต่อได้ 24 ชม.') }}</p>
            @foreach ($form->contacts as $index => $contact)
                <p class="rf-perm-contact-line">
                    {{ $index + 1 }}. {{ $contact->contact_name }}{{ trim((string) $contact->contact_phone) !== '' ? ' ' . $contact->contact_phone : '' }}
                </p>
            @endforeach
        </div>
    @endif

    <p class="rf-close rf-perm-close">{{ __('จึงเรียนมาเพื่อทราบและดำเนินการต่อไป') }}</p>

    @include('partials.standard-signature-block', ['variant' => 'clean', 'slots' => [
    ['src' => is_file(public_path('assets/images/licens.jpg')) ? asset('assets/images/licens.jpg') : null] + \App\Support\DocumentSignatureSlot::paper('ขอแสดงความนับถือ', null, 'พ.อ. ' . (trim((string) $form->signatory_name) ?: '........................................'), null, trim((string) $form->signatory_position)),
]])
<p class="rf-sig-co text-center" style="width: 50%; margin-left: 50%;">{{ __('บริษัท รักษาความปลอดภัย อนุพล อินเตอร์กรุ๊ป จำกัด') }}</p>
</div>

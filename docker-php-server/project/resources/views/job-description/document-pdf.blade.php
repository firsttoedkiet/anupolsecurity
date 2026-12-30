<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('ใบกำหนดหน้าที่งาน') }}</title>
    @include('partials.standard-print-styles', ['isPdf' => true])
    <style>
        .row { display: table; width: 100%; table-layout: fixed; }
        .row > [class*="col-"] { display: table-cell; vertical-align: top; padding: 4px; }
        .paper-form ol { padding-left: 18px; margin-bottom: 0.6rem; }
        .paper-form li { margin-bottom: 4px; }
        h3.doc-title { text-align: center; font-size: 20pt; margin: 8px 0 4px; text-decoration: underline; }
        h5.doc-sub { text-align: center; font-size: 16pt; margin: 0 0 12px; }
        h6.section { font-size: 16pt; font-weight: bold; margin: 10px 0 6px; }
    </style>
</head>
<body>

@include('partials.print-company-letterhead', [
    'letterheadRowClass' => 'row align-items-start mb-2 pb-2',
    'letterheadPdfMode' => true,
])

<div class="paper-form">
    <h3 class="doc-title">{{ __('ใบกำหนดหน้าที่งาน') }}</h3>
    <h5 class="doc-sub">JOB DESCRIPTION</h5>

    <div style="margin-bottom: 8px;"><strong>{{ __('ตำแหน่ง') }}</strong> {{ $jobDescription->position ?? '-' }}</div>
    <div style="margin-bottom: 8px;"><strong>{{ __('ผู้บังคับบัญชา') }}</strong> {{ $jobDescription->superior ?? '-' }}</div>
    <div style="margin-bottom: 12px;"><strong>{{ __('ผู้ใต้บังคับบัญชา') }}</strong> {{ $jobDescription->subordinates ?? '-' }}</div>

    @if (!empty($jobDescription->responsibilities))
    <h6 class="section">{{ __('หน้าที่ความรับผิดชอบและอำนาจการตัดสินใจ') }}</h6>
    <ol>
        @foreach ($jobDescription->responsibilities as $r)
            @if (!empty(trim((string) $r)))
            <li>{{ $r }}</li>
            @endif
        @endforeach
    </ol>
    @endif

    @if (!empty($jobDescription->qualifications))
    <h6 class="section">{{ __('คุณสมบัติ') }}</h6>
    <ol>
        @foreach ($jobDescription->qualifications as $q)
            @if (!empty(trim((string) $q)))
            <li>{{ $q }}</li>
            @endif
        @endforeach
    </ol>
    @endif

    @if (!empty($jobDescription->essential_abilities))
    <h6 class="section">{{ __('ความสามารถที่จำเป็น (การฝึกอบรมพื้นฐาน)') }}</h6>
    <ol>
        @foreach ($jobDescription->essential_abilities as $a)
            @if (!empty(trim((string) $a)))
            <li>{{ $a }}</li>
            @endif
        @endforeach
    </ol>
    @endif

    @include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper('ผู้จัดทำ', $jobDescription->prepared_signature, $jobDescription->prepared_by_name, forPdf: true),
        \App\Support\DocumentSignatureSlot::paper('ผู้ทบทวน', $jobDescription->reviewed_signature, $jobDescription->reviewed_by_name, forPdf: true),
        \App\Support\DocumentSignatureSlot::paper('ผู้อนุมัติ', $jobDescription->approved_signature, $jobDescription->approved_by_name, forPdf: true),
        \App\Support\DocumentSignatureSlot::paper('รับทราบในตำแหน่ง', $jobDescription->acknowledged_signature, $jobDescription->acknowledged_by_name, forPdf: true),
    ],
])
</div>
</body>
</html>

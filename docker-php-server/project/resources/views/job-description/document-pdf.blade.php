<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('ใบกำหนดหน้าที่งาน') }}</title>
    <style>
        body { font-family: "TH Sarabun New", "DejaVu Sans", sans-serif; font-size: 14pt; color: #000; line-height: 0.9; margin: 12px; }
        .row { display: table; width: 100%; table-layout: fixed; }
        .row > [class*="col-"] { display: table-cell; vertical-align: top; padding: 4px; }
        .paper-form ol { padding-left: 18px; margin-bottom: 0.6rem; }
        .paper-form li { margin-bottom: 4px; }
        .signature-table { width: 100%; table-layout: fixed; border-collapse: collapse; font-size: 13pt; margin-top: 12px; page-break-inside: avoid; }
        .signature-table th, .signature-table td { border: 1px solid #000; padding: 6px; }
        .signature-table th { border-bottom: 1px solid #000; text-align: center; }
        .signature-cell-name { min-height: 70px; vertical-align: middle; text-align: center; }
        .signature-cell { min-height: 28px; vertical-align: bottom; text-align: center; font-size: 13pt; }
        .signature-inline-img { max-height: 64px; max-width: 100%; }
        h3.doc-title { text-align: center; font-size: 18pt; margin: 8px 0 4px; text-decoration: underline; }
        h5.doc-sub { text-align: center; font-size: 14pt; margin: 0 0 12px; }
        h6.section { font-size: 15pt; font-weight: bold; margin: 10px 0 6px; }
    </style>
</head>
<body>
@php
    $embedSig = static function (?string $rel): ?string {
        if ($rel === null || $rel === '') {
            return null;
        }
        if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($rel)) {
            return null;
        }
        $bin = \Illuminate\Support\Facades\Storage::disk('public')->get($rel);
        return 'data:image/png;base64,' . base64_encode($bin);
    };
@endphp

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

    <table class="signature-table">
        <thead>
            <tr>
                <th>{{ __('ผู้จัดทำ') }}</th>
                <th>{{ __('ผู้ทบทวน') }}</th>
                <th>{{ __('ผู้อนุมัติ') }}</th>
                <th>{{ __('รับทราบในตำแหน่ง') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                @php $sigP = $embedSig($jobDescription->prepared_signature); @endphp
                @php $sigR = $embedSig($jobDescription->reviewed_signature); @endphp
                @php $sigA = $embedSig($jobDescription->approved_signature); @endphp
                @php $sigK = $embedSig($jobDescription->acknowledged_signature); @endphp
                <td class="signature-cell-name">
                    @if ($sigP)<img src="{{ $sigP }}" alt="" class="signature-inline-img"/>@else &nbsp; @endif
                </td>
                <td class="signature-cell-name">
                    @if ($sigR)<img src="{{ $sigR }}" alt="" class="signature-inline-img"/>@else &nbsp; @endif
                </td>
                <td class="signature-cell-name">
                    @if ($sigA)<img src="{{ $sigA }}" alt="" class="signature-inline-img"/>@else &nbsp; @endif
                </td>
                <td class="signature-cell-name">
                    @if ($sigK)<img src="{{ $sigK }}" alt="" class="signature-inline-img"/>@else &nbsp; @endif
                </td>
            </tr>
            <tr>
                <td class="signature-cell">{{ $jobDescription->prepared_by_name ?? '' }}</td>
                <td class="signature-cell">{{ $jobDescription->reviewed_by_name ?? '' }}</td>
                <td class="signature-cell">{{ $jobDescription->approved_by_name ?? '' }}</td>
                <td class="signature-cell">{{ $jobDescription->acknowledged_by_name ?? '' }}</td>
            </tr>
        </tbody>
    </table>
</div>
</body>
</html>

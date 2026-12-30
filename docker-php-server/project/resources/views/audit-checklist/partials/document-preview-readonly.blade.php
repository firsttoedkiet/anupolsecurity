@php 
use App\Models\AuditChecklist; 
$d = $checklist->audit_date;
$dateStr = $d ? $d->format('d-m-') . ($d->year + 543) : '';
@endphp
<div class="document-preview audit-checklist-doc" style="max-width: 960px; margin: 0 auto; background: #fff; padding: 24px; box-shadow: 0 0 10px rgba(0,0,0,0.06);">
    @include('partials.standard-print-styles')
<style>
        .audit-checklist-doc {color: #000; font-size: 14px; }
        .audit-checklist-doc .ac-title-main { text-align: center; font-weight: bold; font-size: 22px; margin-bottom: 5px; }
        .audit-checklist-doc .ac-title-sub { text-align: center; font-size: 16px; margin-bottom: 15px; }
        .audit-checklist-doc .ac-table { width: 100%; border-collapse: collapse; border: 1px solid #000; }
        .audit-checklist-doc .ac-table th, .audit-checklist-doc .ac-table td { border: 1px solid #000; padding: 6px; }
        .audit-checklist-doc .ac-table th { text-align: center; vertical-align: middle; font-weight: normal; }
        .audit-checklist-doc .ac-table .col-no { width: 5%; text-align: center; }
        .audit-checklist-doc .ac-table .col-question { width: 45%; text-align: center; }
        .audit-checklist-doc .ac-table .col-result { width: 8.33%; text-align: center; padding: 2px; }
        .audit-checklist-doc .ac-table .col-remark { width: 25%; text-align: center; }
        .audit-checklist-doc .result-header-text { font-size: 11px; line-height: 1.2; display: block; margin-top: 2px; }
    </style>

    <div class="ac-title-main">Audit Checklist</div>
    <div class="ac-title-sub">(คำถามการตรวจติดตามคุณภาพภายใน)</div>

    <div class="table-responsive">
    <table class="ac-table">
        <tr>
            <td colspan="2" style="vertical-align: top; line-height: 1.38;">
                <div>หน่วยงานที่ตรวจติดตาม : {{ $checklist->audited_unit }}</div>
                <div>หัวข้อการตรวจติดตาม</div>
                <div style="margin-top: 5px; white-space: pre-wrap;">{!! nl2br(e($checklist->audit_topics)) !!}</div>
            </td>
            <td colspan="4" style="vertical-align: top; line-height: 1.38;">
                <div>หน้าที่ {{ $checklist->page_no ?: '' }}</div>
                <div>วันที่ {{ $dateStr }}</div>
            </td>
        </tr>
        <tr>
            <th rowspan="2" class="col-no">ที่</th>
            <th rowspan="2" class="col-question">คำถาม</th>
            <th colspan="3">ผลการตรวจ</th>
            <th rowspan="2" class="col-remark">หลักฐาน / สิ่งที่พบ / หมายเหตุ</th>
        </tr>
        <tr>
            <th class="col-result">NC<span class="result-header-text">ไม่<br>สอดคล้อง</span></th>
            <th class="col-result">OB<span class="result-header-text">ข้อสังเกต</span></th>
            <th class="col-result">C<span class="result-header-text">สอดคล้อง</span></th>
        </tr>
        <tbody>
            @php $prevSection = null; @endphp
            @foreach ($checklist->responses as $resp)
                @if ($prevSection !== $resp->snapshot_section && $resp->snapshot_section)
                    @php $prevSection = $resp->snapshot_section; @endphp
                    <tr>
                        <td></td>
                        <td style="font-weight: bold;">{{ e($resp->snapshot_section) }}</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                @endif
                <tr>
                    <td class="text-center" style="vertical-align: top;">{{ e($resp->snapshot_code) }}</td>
                    <td style="vertical-align: top;">{!! nl2br(e($resp->snapshot_text)) !!}</td>
                    @foreach ([AuditChecklist::RESULT_NC, AuditChecklist::RESULT_OB, AuditChecklist::RESULT_C] as $rk)
                        <td class="text-center" style="vertical-align: top; font-weight: bold;">
                            @if (($resp->result ?? null) === $rk)
                                ✓
                            @endif
                        </td>
                    @endforeach
                    <td style="vertical-align: top; font-size: 14pt;">{!! nl2br(e($resp->remarks ?? '')) !!}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>
</div>

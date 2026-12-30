<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <title>ใบตกลงอัตราค่าจ้าง {{ $agreement->agreement_no }}</title>
    @includeIf('marketing.partials.print-style')
</head>
<body>
    <h2 style="text-align:center; margin-bottom: 8px;">ใบตกลงอัตราค่าจ้างพนักงานรักษาความปลอดภัย</h2>
    <p style="text-align:center; margin-top: 0;">เลขที่เอกสาร: <strong>{{ $agreement->agreement_no }}</strong></p>

    <table style="width:100%; border-collapse: collapse; margin-top: 16px;">
        <tr>
            <th style="text-align:left; border:1px solid #333; padding:6px; width:30%;">ลูกค้า</th>
            <td style="border:1px solid #333; padding:6px;">{{ optional(optional($agreement->client)->users)->name ?? '-' }}</td>
        </tr>
        <tr>
            <th style="text-align:left; border:1px solid #333; padding:6px;">ไซต์งาน</th>
            <td style="border:1px solid #333; padding:6px;">{{ optional($agreement->clientLocation)->site_name ?? '-' }}</td>
        </tr>
        <tr>
            <th style="text-align:left; border:1px solid #333; padding:6px;">สัญญาอ้างอิง</th>
            <td style="border:1px solid #333; padding:6px;">{{ optional($agreement->contract)->contract_no ?? '-' }}</td>
        </tr>
        <tr>
            <th style="text-align:left; border:1px solid #333; padding:6px;">จำนวนกำลังพล</th>
            <td style="border:1px solid #333; padding:6px;" class="num-right">{{ number_format($agreement->headcount) }} คน</td>
        </tr>
        <tr>
            <th style="text-align:left; border:1px solid #333; padding:6px;">ผลัดงาน</th>
            <td style="border:1px solid #333; padding:6px;">{{ $agreement->shift_info ?? '-' }}</td>
        </tr>
        <tr>
            <th style="text-align:left; border:1px solid #333; padding:6px;">อัตราค่าจ้างต่อคน/เดือน</th>
            <td style="border:1px solid #333; padding:6px;" class="num-right">{{ number_format((float) $agreement->monthly_rate_per_guard, 2) }} บาท</td>
        </tr>
        <tr>
            <th style="text-align:left; border:1px solid #333; padding:6px;">รวมเป็นเงินต่อเดือน</th>
            <td style="border:1px solid #333; padding:6px;" class="num-right"><strong>{{ number_format((float) $agreement->total_monthly_amount, 2) }} บาท</strong></td>
        </tr>
        <tr>
            <th style="text-align:left; border:1px solid #333; padding:6px;">วันที่มีผลบังคับใช้</th>
            <td style="border:1px solid #333; padding:6px;">{{ btDate($agreement->effective_date, 'd/m/Y') ?? '-' }}</td>
        </tr>
        <tr>
            <th style="text-align:left; border:1px solid #333; padding:6px;">หมายเหตุ</th>
            <td style="border:1px solid #333; padding:6px;">{{ $agreement->notes ?? '-' }}</td>
        </tr>
    </table>

    <div style="margin-top: 16px; text-align:right;">
        <p>สถานะเอกสาร: {{ __(\Illuminate\Support\Str::headline($agreement->status)) }}</p>
    </div>
    @if ($agreement->approver)
        @include('partials.standard-signature-block', ['slots' => [
            \App\Support\DocumentSignatureSlot::make('ผู้อนุมัติ', null, $agreement->approver, $agreement->approved_at, forPdf: true, signedBySelf: true),
        ]])
    @endif
</body>
</html>

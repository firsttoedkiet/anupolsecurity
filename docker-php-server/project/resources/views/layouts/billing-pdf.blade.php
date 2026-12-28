{{-- โครง PDF ร่วมของใบวางบิลและใบเสร็จรับเงิน (dompdf ไม่รองรับ flex จึงใช้ตารางทั้งหมด)
     ต้องส่ง: $document, $documentTitle, $documentNo, $documentDate และ @section('footer') --}}
@php
    $settings = settings();
    $totals = $document->getTotals();
    $companyPhone = trim((string) ($settings['company_phone'] ?? '043042608'));
    $logoPath = public_path('upload/logo/favicon.png');
    $rows = [];
    $rowNo = 0;
    foreach ($document->items as $group) {
        $heading = [];
        if ($group->is_deduction ?? false) {
            $heading[] = __('รายการหัก') . ':';
        } elseif (method_exists($group, 'getInvoiceReferenceText') && ($reference = $group->getInvoiceReferenceText())) {
            $heading[] = $reference;
        }
        $heading[] = $group->description;
        $notes = [$group->notes, $group->notes_extra];
        $rowNo++;
        if ($group->children->isEmpty()) {
            $hasValues = $group->quantity !== null || $group->unit_price !== null || $group->amount !== null;
            $rows[] = ['no' => $rowNo, 'lines' => array_merge($heading, $notes), 'item' => $hasValues ? $group : null];
            continue;
        }
        foreach ($group->children as $index => $child) {
            $lines = $index === 0 ? $heading : [];
            $lines[] = trim(($child->is_deduction ? '(รายการหัก) ' : '') . $child->description);
            if ($index === $group->children->count() - 1) {
                $lines = array_merge($lines, $notes);
            }
            $rows[] = ['no' => $index === 0 ? $rowNo : '', 'lines' => $lines, 'item' => $child];
        }
    }
    $rows = array_map(function ($row) {
        $row['lines'] = array_values(array_filter($row['lines'], fn ($line) => trim((string) $line) !== ''));

        return $row;
    }, $rows);
    // เว้นที่ว่างให้ตารางเต็มหน้าเมื่อรายการน้อย และไม่ดันขึ้นหน้าใหม่เมื่อรายการมาก
    $fillerHeight = max(0, 330 - 20 * array_sum(array_map(fn ($row) => max(1, count($row['lines'])), $rows)));
@endphp
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $documentTitle }} {{ $documentNo }}</title>
    <style>
        @page { size: A4; margin: 10mm; }
        body { font-family: "Anupol Thai", "DejaVu Sans", sans-serif; font-size: 13pt; line-height: 0.9; color: #000; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; padding: 0; }
        .header td { padding-right: 8px; }
        .company-name { font-size: 16pt; font-weight: bold; }
        .company-line { font-size: 11pt; }
        .doc-title { font-size: 16pt; font-weight: bold; text-align: center; margin-bottom: 4px; }
        .box { border: 1.5px solid #000; border-radius: 6px; padding: 3px 8px 6px; }
        .badge { text-align: center; font-weight: bold; margin-top: 4px; }
        .customer { margin-top: 10px; }
        .customer .label { white-space: nowrap; font-weight: bold; padding-right: 6px; width: 1%; }
        .book { text-align: center; font-weight: bold; padding: 10px 6px 14px; }
        .items { margin-top: 10px; border: 2px solid #000; }
        .items th { border-right: 1px solid #000; border-bottom: 2px solid #000; padding: 2px 4px 5px; text-align: center; }
        .items th span { font-weight: normal; font-size: 11pt; }
        .items td { border-right: 1px solid #000; padding: 1px 6px 3px; }
        .items .totals td { font-weight: bold; white-space: nowrap; }
        .items .first-total td, .items .amount-text td { border-top: 1.5px solid #000; }
        .items .amount-text td { font-weight: bold; padding: 4px 10px 7px; }
        .num { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .footer { border: 2px solid #000; border-radius: 6px; margin-top: 10px; padding: 8px 12px 10px; page-break-inside: avoid; }
        .footer td { vertical-align: bottom; padding: 2px 4px 2px 0; }
        .footer .caption { white-space: nowrap; font-weight: bold; width: 1%; }
        .line { border-bottom: 1px dotted #000; text-align: center; height: 30px; }
        .signature { max-height: 34px; max-width: 130px; }
        .check { display: inline-block; width: 11px; height: 11px; border: 1px solid #000; border-radius: 6px; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td style="width: 85px;">
                @if (file_exists($logoPath))<img src="{{ $logoPath }}" style="width: 78px;" alt="">@endif
            </td>
            <td>
                <div class="company-name">{{ $settings['company_name'] ?? 'บริษัท รักษาความปลอดภัย อนุพล อินเตอร์กรุ๊ป จำกัด' }}</div>
                <div class="company-line" style="font-weight: bold;">SECURITY ANUPOL INTERGROUP CO., LTD.</div>
                <div class="company-line">{{ $settings['company_address'] ?? '137/2 หมู่ที่ 15 ตำบลเมืองเก่า อำเภอเมืองขอนแก่น จังหวัดขอนแก่น 40000' }}</div>
                @if ($companyPhone !== '')<div class="company-line">โทร. {{ $companyPhone }}</div>@endif
                <div class="company-line">137/2 Moo 15 Tambon Muang Kao, Amphur Muang, Khon Kaen, 40000 @if ($companyPhone !== '')Tel. {{ $companyPhone }}@endif</div>
            </td>
            <td style="width: 34%; padding-right: 0;">
                <div class="doc-title">{{ $documentTitle }}</div>
                <div class="box badge">สำนักงานใหญ่</div>
                <div class="box badge">เลขประจำตัวผู้เสียภาษี : {{ $settings['company_tax_id'] ?? '0105552128523' }}</div>
            </td>
        </tr>
    </table>

    <table class="customer">
        <tr>
            <td style="width: 74%; padding-right: 8px;">
                <div class="box">
                    <table>
                        <tr><td class="label">วันที่ ( Date ) :</td><td>{{ dateFormatThaiBuddhist($documentDate) }}</td></tr>
                        <tr><td class="label">ชื่อลูกค้า ( Cust.Name ) :</td><td>{{ $document->getDisplayCustomerName() }}</td></tr>
                        <tr><td class="label">ที่อยู่ ( Addr. ) :</td><td>{{ $document->getDisplayCustomerAddress() }}</td></tr>
                        <tr><td class="label">เลขประจำตัวผู้เสียภาษี :</td><td>{{ $document->getDisplayCustomerTaxId() }}</td></tr>
                    </table>
                </div>
            </td>
            <td>
                <div class="box book">เล่มที่ {{ $document->book_no ?? '001' }}</div>
                <div class="box book" style="margin-top: 6px;">เลขที่ {{ $documentNo }}</div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 8%;">ลำดับที่<br><span>No.</span></th>
                <th style="width: 47%;">รายการ<br><span>Description</span></th>
                <th style="width: 10%;">จำนวน<br><span>Unit</span></th>
                <th style="width: 15%;">ราคา/หน่วย<br><span>Unit Price</span></th>
                <th style="width: 20%;">จำนวนเงิน<br><span>Amount</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td class="center">{{ $row['no'] }}</td>
                    <td>{!! implode('<br>', array_map('e', $row['lines'])) !!}</td>
                    @if ($child = $row['item'])
                        <td class="center">{{ number_format($child->quantity, (float) $child->quantity == round($child->quantity) ? 0 : 2) }}</td>
                        <td class="num">{{ number_format($child->unit_price, 2) }}</td>
                        <td class="num">{{ $child->is_deduction ? '-' : '' }}{{ number_format($child->amount, 2) }}</td>
                    @else
                        <td></td><td></td><td></td>
                    @endif
                </tr>
            @endforeach
            @if ($fillerHeight > 0)
                <tr><td style="height: {{ $fillerHeight }}px;"></td><td></td><td></td><td></td><td></td></tr>
            @endif
            <tr class="totals first-total">
                <td colspan="2"></td>
                <td colspan="2">รวม SUB TOTAL</td>
                <td class="num">{{ number_format($totals['sub_total'], 2) }}</td>
            </tr>
            @if ($totals['vat_included'] ?? true)
                <tr class="totals">
                    <td colspan="2"></td>
                    <td colspan="2">ภาษีมูลค่าเพิ่ม VAT ({{ number_format($totals['vat_rate'] * 100, 0) }}%)</td>
                    <td class="num">{{ number_format($totals['vat_amount'], 2) }}</td>
                </tr>
            @endif
            <tr class="totals">
                <td colspan="2"></td>
                <td colspan="2">จำนวนเงินทั้งสิ้น TOTAL</td>
                <td class="num">{{ number_format($totals['total_amount'], 2) }}</td>
            </tr>
            <tr class="amount-text">
                <td colspan="5">(ตัวอักษร) {{ bahtText($totals['total_amount'], true) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        @yield('footer')
        @if ($document->attachment)
            <div style="margin-top: 8px;"><strong>ไฟล์แนบ:</strong> {{ $document->attachment }}</div>
        @endif
    </div>
</body>
</html>

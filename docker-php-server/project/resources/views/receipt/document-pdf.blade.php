@extends('layouts.billing-pdf', [
    'document' => $receipt,
    'documentTitle' => __('ใบเสร็จรับเงิน / ใบกำกับภาษี'),
    'documentNo' => $receipt->ref_no ?? 'R' . $receipt->receipt_prefix_id,
    'documentDate' => $receipt->receipt_date,
])

@section('footer')
    <table>
        <tr>
            <td class="caption">ชำระโดย</td>
            <td style="width: 1%; white-space: nowrap; padding-left: 8px;"><span class="check"></span> เงินสด</td>
            <td style="width: 1%; white-space: nowrap; padding-left: 8px;"><span class="check"></span> เช็คธนาคาร</td>
            <td class="line"></td>
            <td style="width: 1%; white-space: nowrap; padding-left: 8px;">สาขา</td>
            <td class="line"></td>
        </tr>
    </table>
    <table>
        <tr>
            <td style="width: 1%; white-space: nowrap;">เลขที่</td>
            <td class="line"></td>
            <td style="width: 1%; white-space: nowrap; padding-left: 8px;">จำนวนเงิน</td>
            <td class="line"></td>
            <td style="width: 1%; white-space: nowrap;">บาท</td>
            <td style="width: 1%; white-space: nowrap; padding-left: 8px;">รับเงินวันที่</td>
            <td class="line">{{ $receipt->payment_received_date ? dateFormatThaiBuddhist($receipt->payment_received_date) : '' }}</td>
        </tr>
    </table>
@endsection
